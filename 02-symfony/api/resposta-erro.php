<?php

declare(strict_types=1);

namespace Forge\Http;

require_once __DIR__ . '/../controllers/ler-criacao-tarefa.php';
require_once __DIR__ . '/../services/concluir-tarefa.php';
require_once __DIR__ . '/../services/remover-tarefa.php';
require_once __DIR__ . '/atualizar-tarefa-dto.php';
require_once __DIR__ . '/identificador.php';

// Descreve a resposta; o framework e responsavel por emiti-la.
function respostaErro(\Throwable $erro): array
{
    $status = 500;
    $corpo = ['erro' => 'erro_interno'];
    if ($erro instanceof CorpoMuitoGrande) {
        $status = 413;
        $corpo = ['erro' => 'corpo_muito_grande'];
    } elseif ($erro instanceof \Forge\Identidade\IdentificadorInvalido) {
        $status = 422;
        $corpo = ['erro' => 'entrada_invalida', 'campos' => ['id' => 'Identificador invalido.']];
    } elseif ($erro instanceof EntradaInvalida) {
        $status = 422;
        $corpo = ['erro' => 'entrada_invalida', 'campos' => $erro->campos()];
    } elseif ($erro instanceof CorpoJsonInvalido) {
        $status = 400;
        $corpo = ['erro' => 'json_invalido'];
    } elseif ($erro instanceof TipoConteudoNaoSuportado) {
        $status = 415;
        $corpo = ['erro' => 'tipo_nao_suportado'];
    } elseif ($erro instanceof \Forge\Aplicacao\AcessoNegado) {
        $status = 403;
        $corpo = ['erro' => 'acesso_negado'];
    } elseif ($erro instanceof \Forge\Aplicacao\TarefaNaoEncontrada
        || $erro instanceof \Forge\Painel\TarefaPainelNaoEncontrada) {
        $status = 404;
        $corpo = ['erro' => 'tarefa_nao_encontrada'];
    } elseif ($erro instanceof \Forge\Painel\RemocaoNaoPermitida) {
        $status = 409;
        $corpo = ['erro' => 'remocao_nao_permitida'];
    } elseif ($erro instanceof \Forge\Painel\DadosInvalidos) {
        $status = 422;
        $campos = $erro->campos();
        $corpo = ['erro' => 'entrada_invalida', 'campos' => array_is_list($campos) ? (object) $campos : $campos];
    }
    return ['status' => $status, 'cabecalhos' => ['Content-Type' => 'application/json'], 'corpo' => $corpo];
}
