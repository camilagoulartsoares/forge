<?php

declare(strict_types=1);

final class Paginador
{
    /** @var array<int, mixed> */
    private array $itens;
    private int $itensPorPagina;

    public function __construct(array $itens, int $itensPorPagina)
    {
        if ($itensPorPagina < 1) {
            throw new InvalidArgumentException('Itens por pagina deve ser positivo.');
        }
        $this->itens = array_values($itens);
        $this->itensPorPagina = $itensPorPagina;
    }

    public function totalItens(): int
    {
        return count($this->itens);
    }

    public function totalPaginas(): int
    {
        $total = $this->totalItens();
        return $total === 0 ? 0 : intdiv($total - 1, $this->itensPorPagina) + 1;
    }

    /** @return array<int, mixed> */
    public function pagina(int $numero): array
    {
        if ($numero < 1) {
            throw new OutOfRangeException('Numero de pagina deve ser positivo.');
        }
        if ($numero > $this->totalPaginas()) {
            throw new OutOfRangeException('Pagina alem do total disponivel.');
        }

        return array_slice($this->itens, ($numero - 1) * $this->itensPorPagina, $this->itensPorPagina);
    }

    public function temProximaPagina(int $numero): bool
    {
        if ($numero < 1 || $numero > $this->totalPaginas()) {
            throw new OutOfRangeException('Numero de pagina deve estar dentro do total disponivel.');
        }

        return $numero < $this->totalPaginas();
    }
}
