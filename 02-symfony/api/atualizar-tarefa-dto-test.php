<?php

declare(strict_types=1);

require_once __DIR__ . '/atualizar-tarefa-dto.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

use Forge\Painel\DadosAtualizacaoTarefa;
use Forge\Painel\DadosInvalidos;
use Forge\Painel\Prioridade;
use Forge\Painel\TarefaPainel;

$dto = DadosAtualizacaoTarefa::fromArray(['titulo' => 'Revisar PR']);
verificarIgual(true, $dto->possuiTitulo());
verificarIgual('Revisar PR', $dto->titulo());
verificarIgual(false, $dto->possuiPrioridade());

$tarefa = new TarefaPainel(1, 'Rascunho', Prioridade::Baixa);
$atualizada = $dto->aplicar($tarefa);
verificarIgual('Revisar PR', $atualizada->titulo());
verificarIgual(Prioridade::Baixa, $atualizada->prioridade());
verificarIgual('Rascunho', $tarefa->titulo());

$dtoCompleto = DadosAtualizacaoTarefa::fromArray(['titulo' => 'Publicar release', 'prioridade' => 'alta']);
$resultado = $dtoCompleto->aplicar($tarefa);
verificarIgual('Publicar release', $resultado->titulo());
verificarIgual(Prioridade::Alta, $resultado->prioridade());

verificarExcecao(DadosInvalidos::class, function (): void {
    DadosAtualizacaoTarefa::fromArray([]);
});
verificarExcecao(DadosInvalidos::class, function (): void {
    DadosAtualizacaoTarefa::fromArray(['titulo' => '   ']);
});
verificarExcecao(DadosInvalidos::class, function (): void {
    DadosAtualizacaoTarefa::fromArray(['prioridade' => 'urgente']);
});

try {
    DadosAtualizacaoTarefa::fromArray(['titulo' => '', 'prioridade' => 'urgente']);
    throw new RuntimeException('Deveria ter lancado DadosInvalidos.');
} catch (DadosInvalidos $erro) {
    verificarIgual(true, array_key_exists('titulo', $erro->campos()));
    verificarIgual(true, array_key_exists('prioridade', $erro->campos()));
}

try {
    DadosAtualizacaoTarefa::fromArray(['titulo' => 'Valido', 'concluida' => true]);
    throw new RuntimeException('Deveria ter lancado DadosInvalidos.');
} catch (DadosInvalidos $erro) {
    verificarIgual('Campo nao permitido.', $erro->campos()['concluida']);
    verificarIgual(false, array_key_exists('titulo', $erro->campos()));
}
verificarExcecao(DadosInvalidos::class, function (): void {
    DadosAtualizacaoTarefa::fromArray(['concluida' => true]);
});

verificarExcecao(DadosInvalidos::class, function (): void {
    DadosAtualizacaoTarefa::fromArray([0 => 'campo']);
});

echo 'OK: atualizar-tarefa-dto' . PHP_EOL;
