<?php

declare(strict_types=1);

namespace Forge\Http;

require_once __DIR__ . '/ler-criacao-tarefa.php';
require_once __DIR__ . '/../api/resposta-erro.php';
require_once __DIR__ . '/../services/atualizar-tarefa-parcial.php';
require_once __DIR__ . '/../api/identificador.php';
require_once __DIR__ . '/../../01-fundamentos/php/introducao/exemplos/json-estrito.php';

function lerCorpoAtualizacao(string $corpo, string $tipo): array
{
    if (preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $tipo)
        || strtolower(trim(explode(';', $tipo, 2)[0])) !== 'application/json') {
        throw new TipoConteudoNaoSuportado('Esperado application/json.');
    }
    if (strlen($corpo) > 16384) {
        throw new CorpoMuitoGrande('Corpo excede 16 KiB.');
    }
    try {
        $entrada = \Forge\Json\decodificarJson($corpo);
    } catch (\JsonException $erro) {
        throw new CorpoJsonInvalido('Corpo JSON invalido.', $erro->getCode(), $erro);
    }
    if (!$entrada instanceof \stdClass) {
        throw new CorpoJsonInvalido('Esperado objeto JSON.');
    }

    return get_object_vars($entrada);
}

function atualizarTarefaHttp(int $id, string $corpo, string $tipo, \Forge\Painel\AtualizarTarefaParcial $servico): array
{
    if (!\Forge\Identidade\identificadorValido($id)) {
        return respostaErro(new \Forge\Identidade\IdentificadorInvalido('Identificador invalido.'));
    }
    try {
        $dados = \Forge\Painel\DadosAtualizacaoTarefa::fromArray(lerCorpoAtualizacao($corpo, $tipo));
        $tarefa = $servico->executar($id, $dados);
        return ['status' => 200, 'cabecalhos' => ['Content-Type' => 'application/json'], 'corpo' => [
            'id' => $tarefa->id(),
            'titulo' => $tarefa->titulo(),
            'prioridade' => $tarefa->prioridade()->value,
            'concluida' => $tarefa->concluida(),
        ]];
    } catch (\Forge\Painel\DadosInvalidos $erro) {
        return ['status' => 422, 'cabecalhos' => ['Content-Type' => 'application/json'],
            'corpo' => ['erro' => 'entrada_invalida', 'campos' => $erro->campos()]];
    } catch (\Forge\Painel\TarefaPainelNaoEncontrada $erro) {
        return ['status' => 404, 'cabecalhos' => ['Content-Type' => 'application/json'],
            'corpo' => ['erro' => 'tarefa_nao_encontrada']];
    } catch (\Throwable $erro) {
        return respostaErro($erro);
    }
}
