<?php

declare(strict_types=1);

namespace Forge\Painel;

require_once __DIR__ . '/../services/painel-tarefas.php';
require_once __DIR__ . '/validar-titulo.php';

use function Forge\Tarefas\validarTitulo;

final class DadosInvalidos extends \InvalidArgumentException
{
    private array $campos;

    public function __construct(array $campos)
    {
        if ($campos === []) {
            throw new \InvalidArgumentException('Informe erros de campos.');
        }
        parent::__construct('Dados de atualizacao invalidos.');
        $this->campos = $campos;
    }

    public function campos(): array
    {
        return $this->campos;
    }
}

final class DadosAtualizacaoTarefa
{
    private ?string $titulo;
    private ?Prioridade $prioridade;

    private function __construct(?string $titulo, ?Prioridade $prioridade)
    {
        $this->titulo = $titulo;
        $this->prioridade = $prioridade;
    }

    public static function fromArray(array $dados): self
    {
        $campos = [];
        foreach ($dados as $campo => $_valor) {
            if ($campo !== 'titulo' && $campo !== 'prioridade') {
                $campos[(string) $campo] = 'Campo nao permitido.';
            }
        }
        $titulo = null;
        if (array_key_exists('titulo', $dados)) {
            $validado = validarTitulo($dados['titulo']);
            if (!$validado['valido']) {
                $campos['titulo'] = $validado['erro'];
            } else {
                $titulo = $validado['titulo'];
            }
        }

        $prioridade = null;
        if (array_key_exists('prioridade', $dados)) {
            if (!is_string($dados['prioridade']) || Prioridade::tryFrom($dados['prioridade']) === null) {
                $campos['prioridade'] = 'Prioridade deve ser baixa, media ou alta.';
            } else {
                $prioridade = Prioridade::from($dados['prioridade']);
            }
        }

        if ($campos !== []) {
            throw new DadosInvalidos($campos);
        }
        if ($titulo === null && $prioridade === null) {
            throw new DadosInvalidos(['_' => 'Informe ao menos um campo para atualizar.']);
        }

        return new self($titulo, $prioridade);
    }

    public function possuiTitulo(): bool
    {
        return $this->titulo !== null;
    }

    public function titulo(): ?string
    {
        return $this->titulo;
    }

    public function possuiPrioridade(): bool
    {
        return $this->prioridade !== null;
    }

    public function prioridade(): ?Prioridade
    {
        return $this->prioridade;
    }

    public function aplicar(TarefaPainel $tarefa): TarefaPainel
    {
        if ($this->titulo !== null) {
            $tarefa = $tarefa->comTitulo($this->titulo);
        }
        if ($this->prioridade !== null) {
            $tarefa = $tarefa->comPrioridade($this->prioridade);
        }

        return $tarefa;
    }
}
