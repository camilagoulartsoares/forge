<?php

declare(strict_types=1);

require_once __DIR__ . '/StatusTarefa.php';
require_once __DIR__ . '/ExcecoesDominio.php';

final class TransicaoTarefa
{
    private StatusTarefa $status;

    public function __construct(StatusTarefa $inicial = StatusTarefa::Pendente)
    {
        $this->status = $inicial;
    }

    public function status(): StatusTarefa
    {
        return $this->status;
    }

    public function transitarPara(StatusTarefa $proximo): void
    {
        if (!$this->status->podeTransitarPara($proximo)) {
            throw new TransicaoDeStatusInvalida($this->status, $proximo);
        }
        $this->status = $proximo;
    }
}
