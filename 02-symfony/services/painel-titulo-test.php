<?php

declare(strict_types=1);

require_once __DIR__ . '/painel-tarefas.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

use Forge\Painel\Prioridade;
use Forge\Painel\TarefaPainel;

$tarefa = new TarefaPainel(1, "  \u{00A0}Revisar\u{00A0}  ", Prioridade::Media);
verificarIgual('Revisar', $tarefa->titulo());
verificarIgual('Publicar', $tarefa->comTitulo('  Publicar  ')->titulo());

foreach (['', '   ', "\u{00A0}", str_repeat('a', 121), "\xff"] as $titulo) {
    verificarExcecao(InvalidArgumentException::class, function () use ($titulo): void {
        new TarefaPainel(1, $titulo, Prioridade::Baixa);
    });
}
$limite = str_repeat('á', 120);
verificarIgual($limite, (new TarefaPainel(2, $limite, Prioridade::Alta))->titulo());

echo "OK: titulo do painel\n";
