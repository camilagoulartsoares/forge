<?php

declare(strict_types=1);

require_once __DIR__ . '/StatusTarefa.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

verificarIgual('pendente', StatusTarefa::Pendente->value);
verificarIgual(StatusTarefa::Pendente, StatusTarefa::from('pendente'));

verificarIgual(true, StatusTarefa::Pendente->podeTransitarPara(StatusTarefa::EmAndamento));
verificarIgual(true, StatusTarefa::Pendente->podeTransitarPara(StatusTarefa::Cancelada));
verificarIgual(false, StatusTarefa::Pendente->podeTransitarPara(StatusTarefa::Concluida));

verificarIgual(true, StatusTarefa::EmAndamento->podeTransitarPara(StatusTarefa::Concluida));
verificarIgual(true, StatusTarefa::EmAndamento->podeTransitarPara(StatusTarefa::Pendente));
verificarIgual(false, StatusTarefa::EmAndamento->podeTransitarPara(StatusTarefa::EmAndamento));

foreach ([StatusTarefa::Concluida, StatusTarefa::Cancelada] as $final) {
    verificarIgual(true, $final->finalizado());
    foreach (StatusTarefa::cases() as $destino) {
        verificarIgual(false, $final->podeTransitarPara($destino));
    }
}

verificarIgual(false, StatusTarefa::Pendente->finalizado());
verificarIgual(false, StatusTarefa::EmAndamento->finalizado());

verificarExcecao(\ValueError::class, function (): void {
    StatusTarefa::from('inexistente');
});

echo 'OK: status-tarefa' . PHP_EOL;
