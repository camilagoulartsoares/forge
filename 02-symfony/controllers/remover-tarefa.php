<?php

declare(strict_types=1);

namespace Forge\Http;

require_once __DIR__ . '/../api/resposta-erro.php';
require_once __DIR__ . '/../api/identificador.php';
require_once __DIR__ . '/../services/remover-tarefa.php';

function removerTarefaHttp(int $id, \Forge\Painel\RemoverTarefa $servico): array
{
    if (!\Forge\Identidade\identificadorValido($id)) {
        return respostaErro(new \Forge\Identidade\IdentificadorInvalido('Identificador invalido.'));
    }
    try {
        $servico->executar($id);
        return ['status' => 204, 'cabecalhos' => [], 'corpo' => null];
    } catch (\Forge\Painel\TarefaPainelNaoEncontrada | \Forge\Painel\RemocaoNaoPermitida $erro) {
        return respostaErro($erro);
    } catch (\Throwable $erro) {
        return respostaErro($erro);
    }
}
