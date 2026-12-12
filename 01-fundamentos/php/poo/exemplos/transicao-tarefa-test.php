<?php

declare(strict_types=1);

require_once __DIR__ . '/TransicaoTarefa.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$tarefa = new TransicaoTarefa();
verificarIgual(StatusTarefa::Pendente, $tarefa->status());

$tarefa->transitarPara(StatusTarefa::EmAndamento);
verificarIgual(StatusTarefa::EmAndamento, $tarefa->status());

verificarExcecao(TransicaoDeStatusInvalida::class, function () use ($tarefa): void {
    $tarefa->transitarPara(StatusTarefa::EmAndamento);
});
verificarIgual(StatusTarefa::EmAndamento, $tarefa->status());

$tarefa->transitarPara(StatusTarefa::Concluida);
verificarIgual(StatusTarefa::Concluida, $tarefa->status());

verificarExcecao(TransicaoDeStatusInvalida::class, function () use ($tarefa): void {
    $tarefa->transitarPara(StatusTarefa::Pendente);
});
verificarExcecao(ExcecaoDominio::class, function () use ($tarefa): void {
    $tarefa->transitarPara(StatusTarefa::EmAndamento);
});
verificarIgual(StatusTarefa::Concluida, $tarefa->status());

$cancelada = new TransicaoTarefa(StatusTarefa::EmAndamento);
$cancelada->transitarPara(StatusTarefa::Cancelada);
verificarIgual(true, $cancelada->status()->finalizado());

echo 'OK: transicao-tarefa' . PHP_EOL;
