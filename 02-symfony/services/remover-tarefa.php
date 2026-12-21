<?php

declare(strict_types=1);

namespace Forge\Painel;

require_once __DIR__ . '/painel-tarefas.php';

final class RemocaoNaoPermitida extends \DomainException {}

final class RemoverTarefa
{
    private RepositorioPainel $repositorio;

    public function __construct(RepositorioPainel $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function executar(int $id): void
    {
        $tarefa = exigirTarefaPainel($this->repositorio, $id);
        if (!$tarefa->concluida()) {
            throw new RemocaoNaoPermitida('Apenas tarefas concluidas podem ser removidas.');
        }

        try {
            $this->repositorio->remover($id);
        } catch (\Throwable $erro) {
            throw new \RuntimeException('Falha ao remover tarefa do painel.', 0, $erro);
        }
    }
}
