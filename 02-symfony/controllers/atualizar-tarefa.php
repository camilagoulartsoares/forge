<?php

declare(strict_types=1);

namespace Forge\Http;

require_once __DIR__ . '/ler-criacao-tarefa.php';
require_once __DIR__ . '/../api/resposta-erro.php';
require_once __DIR__ . '/../services/atualizar-tarefa-parcial.php';
require_once __DIR__ . '/../api/identificador.php';

function lerCorpoAtualizacao(string $corpo, string $tipo): array
{
    return get_object_vars(lerObjetoJson($corpo, $tipo));
}

function atualizarTarefaHttp(int $id, string $corpo, string $tipo, \Forge\Painel\AtualizarTarefaParcial $servico): array
{
    if (!\Forge\Identidade\identificadorValido($id)) {
        return respostaErro(new \Forge\Identidade\IdentificadorInvalido('Identificador invalido.'));
    }
    try {
        $dados = \Forge\Painel\DadosAtualizacaoTarefa::fromArray(lerCorpoAtualizacao($corpo, $tipo));
        $tarefa = $servico->executar($id, $dados);
        return ['status' => 200, 'cabecalhos' => ['Content-Type' => 'application/json'], 'corpo' => [
            'id' => $tarefa->id(),
            'titulo' => $tarefa->titulo(),
            'prioridade' => $tarefa->prioridade()->value,
            'concluida' => $tarefa->concluida(),
        ]];
    } catch (\Forge\Painel\DadosInvalidos | \Forge\Painel\TarefaPainelNaoEncontrada $erro) {
        return respostaErro($erro);
    } catch (\Throwable $erro) {
        return respostaErro($erro);
    }
}
