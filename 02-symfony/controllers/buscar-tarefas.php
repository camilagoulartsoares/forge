<?php

declare(strict_types=1);

namespace Forge\Http;

require_once __DIR__ . '/ler-criacao-tarefa.php';
require_once __DIR__ . '/../api/resposta-erro.php';
require_once __DIR__ . '/../services/buscar-tarefas-por-criterio.php';

function criterioDaConsulta(array $consulta): \Forge\Painel\CriterioBusca
{
    foreach (array_keys($consulta) as $campo) {
        if (!is_string($campo) || !in_array($campo, ['prioridade', 'concluida', 'texto'], true)) {
            $nome = !is_string($campo) ? 'parametro_' . $campo
                : (trim($campo) !== '' && preg_match('//u', $campo) === 1 && preg_match('/\p{Cc}/u', $campo) !== 1
                    ? $campo : 'parametro_invalido');
            throw new EntradaInvalida([$nome => 'Campo nao permitido.']);
        }
    }
    $prioridade = null;
    if (array_key_exists('prioridade', $consulta)) {
        $valor = $consulta['prioridade'];
        $prioridade = is_string($valor) ? \Forge\Painel\Prioridade::tryFrom($valor) : null;
        if ($prioridade === null) {
            throw new EntradaInvalida(['prioridade' => 'Prioridade deve ser baixa, media ou alta.']);
        }
    }

    $concluida = null;
    if (array_key_exists('concluida', $consulta)) {
        $valor = $consulta['concluida'];
        if ($valor !== 'true' && $valor !== 'false') {
            throw new EntradaInvalida(['concluida' => 'Concluida deve ser true ou false.']);
        }
        $concluida = $valor === 'true';
    }

    $texto = null;
    if (array_key_exists('texto', $consulta)) {
        if (!is_string($consulta['texto']) || trim($consulta['texto']) === ''
            || preg_match('//u', $consulta['texto']) !== 1) {
            throw new EntradaInvalida(['texto' => 'Texto de busca nao pode ser vazio.']);
        }
        $texto = $consulta['texto'];
    }

    return new \Forge\Painel\CriterioBusca($prioridade, $concluida, $texto);
}

function buscarTarefasHttp(array $consulta, \Forge\Painel\BuscarTarefasPorCriterio $servico): array
{
    try {
        $criterio = criterioDaConsulta($consulta);
        $tarefas = $servico->executar($criterio);
        return ['status' => 200, 'cabecalhos' => ['Content-Type' => 'application/json'],
            'corpo' => array_map(static fn (\Forge\Painel\TarefaPainel $tarefa): array => [
                'id' => $tarefa->id(),
                'titulo' => $tarefa->titulo(),
                'prioridade' => $tarefa->prioridade()->value,
                'concluida' => $tarefa->concluida(),
            ], $tarefas)];
    } catch (\Throwable $erro) {
        return respostaErro($erro);
    }
}
