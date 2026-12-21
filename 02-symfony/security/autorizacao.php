<?php

declare(strict_types=1);

namespace Forge\Autorizacao;

use function Forge\Identidade\identificadorValido;

require_once __DIR__ . '/../api/identificador.php';

function podeAlterarTarefa(?int $usuarioAutenticado, int $proprietario): bool
{
    return identificadorValido($usuarioAutenticado) && identificadorValido($proprietario)
        && $usuarioAutenticado === $proprietario;
}

function filtrarTarefasAutorizadas(?int $usuarioAutenticado, array $tarefas): array
{
    if (!identificadorValido($usuarioAutenticado)) {
        return [];
    }
    $autorizadas = [];
    foreach ($tarefas as $tarefa) {
        if (is_array($tarefa) && ($tarefa['proprietarioId'] ?? null) === $usuarioAutenticado) {
            $autorizadas[] = $tarefa;
        }
    }

    return $autorizadas;
}
