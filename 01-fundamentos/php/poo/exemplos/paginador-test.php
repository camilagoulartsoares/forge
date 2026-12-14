<?php

declare(strict_types=1);

require_once __DIR__ . '/Paginador.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$paginador = new Paginador(range(1, 10), 3);
verificarIgual(10, $paginador->totalItens());
verificarIgual(4, $paginador->totalPaginas());
verificarIgual([1, 2, 3], $paginador->pagina(1));
verificarIgual([4, 5, 6], $paginador->pagina(2));
verificarIgual([7, 8, 9], $paginador->pagina(3));
verificarIgual([10], $paginador->pagina(4));
verificarIgual(true, $paginador->temProximaPagina(1));
verificarIgual(false, $paginador->temProximaPagina(4));

verificarExcecao(OutOfRangeException::class, function () use ($paginador): void {
    $paginador->pagina(0);
});
verificarExcecao(OutOfRangeException::class, function () use ($paginador): void {
    $paginador->pagina(5);
});

$vazio = new Paginador([], 5);
verificarIgual(0, $vazio->totalPaginas());
verificarExcecao(OutOfRangeException::class, function () use ($vazio): void {
    $vazio->pagina(1);
});

$exato = new Paginador(range(1, 6), 3);
verificarIgual(2, $exato->totalPaginas());
verificarIgual([4, 5, 6], $exato->pagina(2));
verificarIgual(false, $exato->temProximaPagina(2));
verificarExcecao(OutOfRangeException::class, function () use ($paginador): void {
    $paginador->temProximaPagina(0);
});
verificarExcecao(OutOfRangeException::class, function () use ($paginador): void {
    $paginador->temProximaPagina(5);
});
verificarExcecao(OutOfRangeException::class, function () use ($vazio): void {
    $vazio->temProximaPagina(1);
});

verificarExcecao(InvalidArgumentException::class, function (): void {
    new Paginador([1, 2], 0);
});

echo 'OK: paginador' . PHP_EOL;
