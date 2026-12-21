<?php

declare(strict_types=1);

namespace Forge\Painel;

require_once __DIR__ . '/painel-tarefas.php';
require_once __DIR__ . '/../api/atualizar-tarefa-dto.php';

final class AtualizarTarefaParcial
{
    private RepositorioPainel $repositorio;

    public function __construct(RepositorioPainel $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function executar(int $id, DadosAtualizacaoTarefa $dados): TarefaPainel
    {
        $tarefa = exigirTarefaPainel($this->repositorio, $id);

        $atualizada = $dados->aplicar($tarefa);
        try {
            $this->repositorio->salvar($atualizada);
        } catch (\Throwable $erro) {
            throw new \RuntimeException('Falha ao persistir tarefa do painel.', 0, $erro);
        }

        return $atualizada;
    }
}
