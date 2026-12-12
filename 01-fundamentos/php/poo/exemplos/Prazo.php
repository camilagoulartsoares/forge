<?php

declare(strict_types=1);

final class Prazo
{
    private DateTimeImmutable $vencimento;

    public function __construct(DateTimeImmutable $vencimento)
    {
        $this->vencimento = $vencimento;
    }

    public static function apartirDeDias(int $dias, DateTimeImmutable $referencia): self
    {
        if ($dias < 0) {
            throw new InvalidArgumentException('Quantidade de dias deve ser zero ou positiva.');
        }

        return new self($referencia->modify(sprintf('+%d days', $dias)));
    }

    public function vencimento(): DateTimeImmutable
    {
        return $this->vencimento;
    }

    public function estaVencido(DateTimeImmutable $referencia): bool
    {
        return $referencia > $this->vencimento;
    }

    public function diasRestantes(DateTimeImmutable $referencia): int
    {
        $diferenca = $referencia->diff($this->vencimento);
        $dias = (int) $diferenca->days;

        return $diferenca->invert === 1 ? -$dias : $dias;
    }
}
