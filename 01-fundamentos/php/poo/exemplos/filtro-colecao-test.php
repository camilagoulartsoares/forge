<?php

declare(strict_types=1);

require_once __DIR__ . '/FiltroColecao.php';
require_once __DIR__ . '/../../testes-automatizados/exemplos/verificacoes.php';

$numeros = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

$par = static fn (int $n): bool => $n % 2 === 0;
$maiorQueCinco = static fn (int $n): bool => $n > 5;

verificarIgual([6, 8, 10], FiltroColecao::combinar($numeros, $par, $maiorQueCinco));
verificarIgual([2, 4, 6, 8, 10], FiltroColecao::combinar($numeros, $par));
verificarIgual([2, 4, 6, 7, 8, 9, 10], FiltroColecao::combinarQualquer($numeros, $par, $maiorQueCinco));

verificarIgual([], FiltroColecao::combinar([], $par));
verificarIgual([], FiltroColecao::combinar($numeros, static fn (int $n): bool => $n > 100));

verificarExcecao(InvalidArgumentException::class, function () use ($numeros): void {
    FiltroColecao::combinar($numeros);
});
verificarExcecao(InvalidArgumentException::class, function () use ($numeros): void {
    FiltroColecao::combinarQualquer($numeros);
});
$sempre = static fn ($item): bool => true;
verificarExcecao(InvalidArgumentException::class, function () use ($sempre): void {
    FiltroColecao::combinar([1 => 10], $sempre);
});
verificarExcecao(InvalidArgumentException::class, function () use ($sempre): void {
    FiltroColecao::combinarQualquer([2 => 'a'], $sempre);
});

$pessoas = [
    ['nome' => 'Ana', 'idade' => 30, 'ativa' => true],
    ['nome' => 'Bruno', 'idade' => 17, 'ativa' => true],
    ['nome' => 'Carla', 'idade' => 42, 'ativa' => false],
];
$adulta = static fn (array $p): bool => $p['idade'] >= 18;
$ativa = static fn (array $p): bool => $p['ativa'];
$resultado = FiltroColecao::combinar($pessoas, $adulta, $ativa);
verificarIgual(1, count($resultado));
verificarIgual('Ana', $resultado[0]['nome']);

$falhar = static function (): bool {
    throw new RuntimeException('Este predicado nao deveria ser chamado.');
};
verificarIgual([], FiltroColecao::combinar([1], $par, $falhar));
verificarIgual([2], FiltroColecao::combinarQualquer([2], $par, $falhar));

echo 'OK: filtro-colecao' . PHP_EOL;
