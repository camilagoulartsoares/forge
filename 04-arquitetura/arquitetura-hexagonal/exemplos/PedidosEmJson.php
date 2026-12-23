<?php

declare(strict_types=1);

namespace Forge\Pedidos;

require_once __DIR__ . '/ArmazenamentoPedidos.php';
require_once __DIR__ . '/../../../01-fundamentos/php/introducao/exemplos/json-estrito.php';

/** Adaptador didatico para arquivos locais; todos os escritores devem respeitar o mesmo lock. */
final class PedidosEmJson implements ArmazenamentoPedidos
{
    private string $arquivo;

    public function __construct(string $arquivo)
    {
        $diretorio = realpath(dirname($arquivo));
        if ($diretorio === false || !is_dir($diretorio) || is_dir($arquivo)) {
            throw new \InvalidArgumentException('Diretorio de armazenamento invalido.');
        }
        $this->arquivo = $diretorio . DIRECTORY_SEPARATOR . basename($arquivo);
        $this->garantirCaminhosRegulares();
    }

    public function existe(string $id): bool
    {
        return $this->buscar($id) !== null;
    }

    public function buscar(string $id): ?Pedido
    {
        return $this->comLock(function () use ($id) { return $this->ler()['pedido:' . $id] ?? null; }, LOCK_SH);
    }

    public function salvar(Pedido $pedido): void
    {
        $this->comLock(function () use ($pedido) {
            $pedidos = $this->ler();
            $chave = 'pedido:' . $pedido->id();
            if (isset($pedidos[$chave])) {
                throw new \DomainException('Pedido ja existe.');
            }
            $pedidos[$chave] = $pedido;
            $registros = [];
            foreach ($pedidos as $item) {
                $registros[] = ['id' => $item->id(), 'itens' => $item->itens()];
            }
            $json = json_encode($registros, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            $temporario = tempnam(dirname($this->arquivo), 'pedidos-');
            if ($temporario === false) throw new \RuntimeException('Falha ao criar arquivo temporario.');
            try {
                if (realpath(dirname($temporario)) !== dirname($this->arquivo)) {
                    throw new \RuntimeException('Arquivo temporario deve ficar no diretorio de destino.');
                }
                if (file_put_contents($temporario, $json) !== strlen($json)
                    || !rename($temporario, $this->arquivo)) {
                    throw new \RuntimeException('Falha ao persistir pedidos.');
                }
            } finally {
                if (is_file($temporario)) unlink($temporario);
            }
        });
    }

    private function garantirCaminhosRegulares(): void
    {
        clearstatcache(true, $this->arquivo);
        clearstatcache(true, $this->arquivo . '.lock');
        if (is_link($this->arquivo) || is_link($this->arquivo . '.lock')) {
            throw new \RuntimeException('Arquivo e lock nao podem ser links simbolicos.');
        }
        foreach ([$this->arquivo, $this->arquivo . '.lock'] as $caminho) {
            if (file_exists($caminho) && !is_file($caminho)) {
                throw new \RuntimeException('Dados e lock devem ser arquivos regulares.');
            }
        }
    }

    private function comLock(callable $operacao, int $modo = LOCK_EX)
    {
        $this->garantirCaminhosRegulares();
        $lock = fopen($this->arquivo . '.lock', 'c');
        if ($lock === false) throw new \RuntimeException('Falha ao abrir lock.');
        try {
            if (!flock($lock, $modo)) throw new \RuntimeException('Falha ao adquirir lock.');
            return $operacao();
        } finally {
            fclose($lock);
        }
    }

    private function ler(): array
    {
        // Limpa o stat cache porque outro processo pode ter criado o arquivo.
        clearstatcache(true, $this->arquivo);
        if (!file_exists($this->arquivo)) return [];
        $json = file_get_contents($this->arquivo);
        if ($json === false) throw new \RuntimeException('Falha ao ler pedidos.');
        $registros = \Forge\Json\decodificarJson($json);
        if (!is_array($registros)) throw new \UnexpectedValueException('Esperada lista de pedidos.');
        $pedidos = [];
        foreach ($registros as $registro) {
            if (!$registro instanceof \stdClass || !isset($registro->id, $registro->itens)
                || !is_string($registro->id) || !is_array($registro->itens)
                || array_diff(array_keys(get_object_vars($registro)), ['id', 'itens']) !== []) {
                throw new \UnexpectedValueException('Registro de pedido invalido.');
            }
            $itens = array_map(function ($item): array {
                if (!$item instanceof \stdClass
                    || array_diff(array_keys(get_object_vars($item)), ['codigo', 'quantidade']) !== []) {
                    throw new \UnexpectedValueException('Item persistido invalido ou com campos desconhecidos.');
                }
                return (array) $item;
            }, $registro->itens);
            $pedido = new Pedido($registro->id, $itens);
            if ($pedido->id() !== $registro->id
                || array_column($pedido->itens(), 'codigo') !== array_column($itens, 'codigo')
                || isset($pedidos['pedido:' . $pedido->id()])) {
                throw new \UnexpectedValueException('Pedido persistido nao canonico ou duplicado.');
            }
            $pedidos['pedido:' . $pedido->id()] = $pedido;
        }
        return $pedidos;
    }
}
