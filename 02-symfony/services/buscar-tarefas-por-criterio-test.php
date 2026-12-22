<?php

declare(strict_types=1);

require_once __DIR__ . '/buscar-tarefas-por-criterio.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

verificarExcecao(InvalidArgumentException::class, static function (): void {
    new Forge\Painel\CriterioBusca(texto: "\xff");
});

echo 'OK: criterio UTF-8 de busca' . PHP_EOL;
