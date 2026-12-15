<?php

declare(strict_types=1);

require_once __DIR__ . '/Prazo.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$hoje = new DateTimeImmutable('2026-01-10');

$prazo = Prazo::apartirDeDias(5, $hoje);
verificarIgual('2026-01-15', $prazo->vencimento()->format('Y-m-d'));
verificarIgual(5, $prazo->diasRestantes($hoje));
verificarIgual(false, $prazo->estaVencido($hoje));

verificarIgual(0, $prazo->diasRestantes(new DateTimeImmutable('2026-01-15')));
verificarIgual(false, $prazo->estaVencido(new DateTimeImmutable('2026-01-15')));

$apos = new DateTimeImmutable('2026-01-20');
verificarIgual(-5, $prazo->diasRestantes($apos));
verificarIgual(true, $prazo->estaVencido($apos));

$imediato = Prazo::apartirDeDias(0, $hoje);
verificarIgual('2026-01-10', $imediato->vencimento()->format('Y-m-d'));
verificarIgual(0, $imediato->diasRestantes($hoje));

verificarExcecao(InvalidArgumentException::class, function () use ($hoje): void {
    Prazo::apartirDeDias(-1, $hoje);
});
verificarExcecao(InvalidArgumentException::class, function () use ($hoje): void {
    Prazo::apartirDeDias(36501, $hoje);
});
verificarIgual('2125-12-17', Prazo::apartirDeDias(36500, $hoje)->vencimento()->format('Y-m-d'));

$fuso = new DateTimeZone('UTC');
$noHorario = new Prazo(new DateTimeImmutable('2026-01-15 10:00:00', $fuso));
verificarIgual(1, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-15 09:00:00', $fuso)));
verificarIgual(1, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-14 10:00:01', $fuso)));
verificarIgual(0, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-15 10:00:00', $fuso)));
verificarIgual(false, $noHorario->estaVencido(new DateTimeImmutable('2026-01-15 09:59:59', $fuso)));
verificarIgual(-1, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-15 10:00:01', $fuso)));
verificarIgual(true, $noHorario->estaVencido(new DateTimeImmutable('2026-01-15 10:00:01', $fuso)));
verificarIgual(-5, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-20 10:00:00', $fuso)));

verificarIgual(1, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-15 09:59:59.999999', $fuso)));
verificarIgual(-1, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-15 10:00:00.000001', $fuso)));
verificarIgual(2, $noHorario->diasRestantes(new DateTimeImmutable('2026-01-14 09:59:59.999999', $fuso)));
$fusoVerao = new DateTimeZone('America/New_York');
$antesDaMudanca = new DateTimeImmutable('2026-10-31 12:00:00', $fusoVerao);
verificarIgual(2, Prazo::apartirDeDias(1, $antesDaMudanca)->diasRestantes($antesDaMudanca));

echo 'OK: prazo' . PHP_EOL;
