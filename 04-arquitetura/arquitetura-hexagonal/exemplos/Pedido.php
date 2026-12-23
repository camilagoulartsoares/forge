<?php

declare(strict_types=1);

namespace Forge\Pedidos;

use InvalidArgumentException;


final class Pedido
{
    private readonly string $id;
    private readonly array $itens;

    public function __construct(string $id, array $itens)
    {
        if (preg_match('//u', $id) !== 1 || $itens === [] || str_contains($id, "\0")) {
            throw new InvalidArgumentException('Pedido exige identificador e itens.');
        }
        $id = trim($id);
        if ($id === '' || preg_match('/\p{Cc}/u', $id) === 1) {
            throw new InvalidArgumentException('Pedido exige identificador e itens.');
        }

        $normalizados = [];
        $codigos = [];
        foreach ($itens as $indice => $item) {
            if ($indice !== count($normalizados)) {
                throw new InvalidArgumentException('Pedido exige identificador e itens.');
            }
            if (!is_array($item) || array_diff(array_keys($item), ['codigo', 'quantidade']) !== []
                || !isset($item['codigo'], $item['quantidade'])
                || !is_string($item['codigo']) || preg_match('//u', $item['codigo']) !== 1) {
                throw new InvalidArgumentException('Item invalido.');
            }
            $codigo = trim($item['codigo']);
            if ($codigo === '' || preg_match('/\p{Cc}/u', $codigo) === 1
                || !is_int($item['quantidade']) || $item['quantidade'] <= 0) {
                throw new InvalidArgumentException('Item invalido.');
            }
            $chaveCodigo = 'codigo:' . $codigo;
            if (isset($codigos[$chaveCodigo])) {
                throw new InvalidArgumentException('Item duplicado.');
            }
            $codigos[$chaveCodigo] = true;
            $normalizados[] = ['codigo' => $codigo, 'quantidade' => $item['quantidade']];
        }
        $this->id = $id;
        $this->itens = $normalizados;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function itens(): array
    {
        return $this->itens;
    }
}
