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
        if ($dias > 36500) {
            throw new InvalidArgumentException('Quantidade de dias excede o limite suportado.');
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
        $segundos = $this->vencimento->getTimestamp() - $referencia->getTimestamp();
        if ($segundos === 0) {
            return 0;
        }
        // Qualquer fração ainda vigente conta como um dia; qualquer atraso também.
        $dias = intdiv($segundos, 86400);
        if ($segundos % 86400 !== 0) {
            $dias += $segundos > 0 ? 1 : -1;
        }

        return $dias;
    }
}
