<?php

declare(strict_types=1);

require_once __DIR__ . '/atualizar-tarefa.php';
require_once __DIR__ . '/../../01-fundamentos/php/testes-automatizados/exemplos/verificacoes.php';

use Forge\Painel\AtualizarTarefaParcial;
use Forge\Painel\PainelEmMemoria;
use Forge\Painel\Prioridade;
use Forge\Painel\TarefaPainel;

function painelComTarefa(): array
{
    $repositorio = new PainelEmMemoria([new TarefaPainel(1, 'Rascunho', Prioridade::Baixa)]);
    return [$repositorio, new AtualizarTarefaParcial($repositorio)];
}

[$repositorio, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{"titulo":"Revisar PR","prioridade":"alta"}', 'application/json', $servico);
verificarIgual(200, $resposta['status']);
verificarIgual('Revisar PR', $resposta['corpo']['titulo']);
verificarIgual('alta', $resposta['corpo']['prioridade']);
verificarIgual(false, $resposta['corpo']['concluida']);
verificarIgual('Revisar PR', $repositorio->buscar(1)->titulo());

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{"titulo":"   "}', 'application/json', $servico);
verificarIgual(422, $resposta['status']);
verificarIgual('entrada_invalida', $resposta['corpo']['erro']);

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(999, '{"titulo":"Qualquer"}', 'application/json', $servico);
verificarIgual(404, $resposta['status']);
verificarIgual('tarefa_nao_encontrada', $resposta['corpo']['erro']);

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(-1, '{"titulo":"Qualquer"}', 'application/json', $servico);
verificarIgual(422, $resposta['status']);

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{}', 'application/json', $servico);
verificarIgual(422, $resposta['status']);

[$repositorio, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{"titulo":"Ok","concluida":true}', 'application/json', $servico);
verificarIgual(422, $resposta['status']);
verificarIgual('Campo nao permitido.', $resposta['corpo']['campos']['concluida']);
verificarIgual('Rascunho', $repositorio->buscar(1)->titulo());
verificarIgual(false, $repositorio->buscar(1)->concluida());

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{"titulo":"X"}', 'text/plain', $servico);
verificarIgual(415, $resposta['status']);

foreach (['[]', '{"titulo":"A","titulo":"B"}', "\"\xff\""] as $corpo) {
    verificarIgual(400, \Forge\Http\atualizarTarefaHttp(1, $corpo, 'application/json', $servico)['status']);
}
verificarIgual(413, \Forge\Http\atualizarTarefaHttp(1, str_repeat(' ', 16385), 'application/json', $servico)['status']);

require_once __DIR__ . '/remover-tarefa.php';
$repositorio = new class implements \Forge\Painel\RepositorioPainel {
    public array $mutacoes = [];
    public function buscar(int $id): ?TarefaPainel { return new TarefaPainel(2, 'Outra', Prioridade::Baixa, true); }
    public function salvar(TarefaPainel $tarefa): void { $this->mutacoes[] = $tarefa->id(); }
    public function remover(int $id): void { $this->mutacoes[] = $id; }
    public function listarTodas(): array { return []; }
};
verificarIgual(500, \Forge\Http\atualizarTarefaHttp(
    1, '{"titulo":"Novo"}', 'application/json', new AtualizarTarefaParcial($repositorio)
)['status']);
verificarIgual(500, \Forge\Http\removerTarefaHttp(1, new \Forge\Painel\RemoverTarefa($repositorio))['status']);
verificarIgual([], $repositorio->mutacoes);

[, $servico] = painelComTarefa();
$resposta = \Forge\Http\atualizarTarefaHttp(1, '{"0":true}', 'application/json', $servico);
verificarIgual(422, $resposta['status']);
verificarIgual('{"erro":"entrada_invalida","campos":{"0":"Campo nao permitido."}}', json_encode($resposta['corpo']));

echo 'OK: controller HTTP de atualizacao parcial' . PHP_EOL;
