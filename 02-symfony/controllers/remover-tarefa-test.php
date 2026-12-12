<?php

declare(strict_types=1);

require_once __DIR__ . '/remover-tarefa.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

use Forge\Painel\PainelEmMemoria;
use Forge\Painel\Prioridade;
use Forge\Painel\RemoverTarefa;
use Forge\Painel\TarefaPainel;

function painelParaRemocao(): array
{
    $repositorio = new PainelEmMemoria([
        new TarefaPainel(1, 'Pendente', Prioridade::Media, false),
        new TarefaPainel(2, 'Concluida', Prioridade::Alta, true),
    ]);
    return [$repositorio, new RemoverTarefa($repositorio)];
}

[$repositorio, $servico] = painelParaRemocao();
$resposta = \Forge\Http\removerTarefaHttp(2, $servico);
verificarIgual(204, $resposta['status']);
verificarIgual(null, $repositorio->buscar(2));

[$repositorio, $servico] = painelParaRemocao();
$resposta = \Forge\Http\removerTarefaHttp(1, $servico);
verificarIgual(409, $resposta['status']);
verificarIgual('remocao_nao_permitida', $resposta['corpo']['erro']);
verificarIgual(true, $repositorio->buscar(1) !== null);

[, $servico] = painelParaRemocao();
$resposta = \Forge\Http\removerTarefaHttp(999, $servico);
verificarIgual(404, $resposta['status']);

[, $servico] = painelParaRemocao();
$resposta = \Forge\Http\removerTarefaHttp(0, $servico);
verificarIgual(422, $resposta['status']);

echo 'OK: controller HTTP de remocao' . PHP_EOL;
