<?php

declare(strict_types=1);

enum StatusTarefa: string
{
    case Pendente = 'pendente';
    case EmAndamento = 'em_andamento';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    /** @return list<self> */
    public function proximosValidos(): array
    {
        return match ($this) {
            self::Pendente => [self::EmAndamento, self::Cancelada],
            self::EmAndamento => [self::Concluida, self::Cancelada, self::Pendente],
            self::Concluida, self::Cancelada => [],
        };
    }

    public function podeTransitarPara(self $proximo): bool
    {
        return in_array($proximo, $this->proximosValidos(), true);
    }

    public function finalizado(): bool
    {
        return $this === self::Concluida || $this === self::Cancelada;
    }
}
