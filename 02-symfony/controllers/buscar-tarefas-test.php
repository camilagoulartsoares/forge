<?php

declare(strict_types=1);

require_once __DIR__ . '/buscar-tarefas.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

use Forge\Painel\BuscarTarefasPorCriterio;
use Forge\Painel\PainelEmMemoria;
use Forge\Painel\Prioridade;
use Forge\Painel\TarefaPainel;

function servicoDeBusca(): BuscarTarefasPorCriterio
{
    $repositorio = new PainelEmMemoria([
        new TarefaPainel(1, 'Revisar PR da API', Prioridade::Alta, false),
        new TarefaPainel(2, 'Atualizar changelog', Prioridade::Baixa, true),
        new TarefaPainel(3, 'Revisar documentacao', Prioridade::Alta, true),
    ]);
    return new BuscarTarefasPorCriterio($repositorio);
}

$resposta = \Forge\Http\buscarTarefasHttp([], servicoDeBusca());
verificarIgual(200, $resposta['status']);
verificarIgual(3, count($resposta['corpo']));

$resposta = \Forge\Http\buscarTarefasHttp(['prioridade' => 'alta'], servicoDeBusca());
verificarIgual(2, count($resposta['corpo']));

$resposta = \Forge\Http\buscarTarefasHttp(['prioridade' => 'alta', 'concluida' => 'false'], servicoDeBusca());
verificarIgual(1, count($resposta['corpo']));
verificarIgual(1, $resposta['corpo'][0]['id']);

$resposta = \Forge\Http\buscarTarefasHttp(['texto' => 'revisar'], servicoDeBusca());
verificarIgual(2, count($resposta['corpo']));

$resposta = \Forge\Http\buscarTarefasHttp(['texto' => 'REVISAR documentacao'], servicoDeBusca());
verificarIgual(1, count($resposta['corpo']));
verificarIgual(3, $resposta['corpo'][0]['id']);

$resposta = \Forge\Http\buscarTarefasHttp(['texto' => 'inexistente'], servicoDeBusca());
verificarIgual(0, count($resposta['corpo']));

$resposta = \Forge\Http\buscarTarefasHttp(['prioridade' => 'urgente'], servicoDeBusca());
verificarIgual(422, $resposta['status']);

$resposta = \Forge\Http\buscarTarefasHttp(['concluida' => 'talvez'], servicoDeBusca());
verificarIgual(422, $resposta['status']);

$resposta = \Forge\Http\buscarTarefasHttp(['texto' => '   '], servicoDeBusca());
verificarIgual(422, $resposta['status']);
verificarIgual(422, \Forge\Http\buscarTarefasHttp(['texto' => "\xff"], servicoDeBusca())['status']);

verificarIgual(422, \Forge\Http\buscarTarefasHttp(['prioridade' => []], servicoDeBusca())['status']);

verificarIgual(422, \Forge\Http\buscarTarefasHttp(['extra' => 'valor'], servicoDeBusca())['status']);
$resposta = \Forge\Http\buscarTarefasHttp([0 => 'valor'], servicoDeBusca());
verificarIgual(422, $resposta['status']);
verificarIgual(['parametro_0' => 'Campo nao permitido.'], $resposta['corpo']['campos']);
foreach (['' => 'vazio', ' ' => 'espaco', "\0" => 'controle', "\xff" => 'utf8'] as $campo => $valor) {
    verificarIgual(422, \Forge\Http\buscarTarefasHttp([$campo => $valor], servicoDeBusca())['status']);
}

echo 'OK: controller HTTP de busca por criterio' . PHP_EOL;
