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
        try {
            $tarefa = $this->repositorio->buscar($id);
        } catch (\Throwable $erro) {
            throw new \RuntimeException('Falha ao consultar tarefas do painel.', 0, $erro);
        }
        if ($tarefa === null) {
            throw new TarefaPainelNaoEncontrada('Tarefa do painel nao encontrada.');
        }
        if ($tarefa->id() !== $id) {
            throw new \UnexpectedValueException('Repositorio retornou outra tarefa.');
        }

        $atualizada = $dados->aplicar($tarefa);
        try {
            $this->repositorio->salvar($atualizada);
        } catch (\Throwable $erro) {
            throw new \RuntimeException('Falha ao persistir tarefa do painel.', 0, $erro);
        }

        return $atualizada;
    }
}
