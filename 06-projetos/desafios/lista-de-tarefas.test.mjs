import test from 'node:test';
import assert from 'node:assert/strict';
import { adicionarTarefa } from '../../03-vue/fundamentos/adicionar-tarefa.mjs';
import { renomearTarefa } from '../../03-vue/fundamentos/renomear-tarefa.mjs';
import { concluirTarefa } from '../../03-vue/fundamentos/concluir-tarefa.mjs';
import { alterarConclusao } from '../../03-vue/fundamentos/alterar-conclusao.mjs';
import { removerTarefa } from '../../03-vue/fundamentos/remover-tarefa.mjs';
import { exportarTarefas } from '../../03-vue/fundamentos/exportar-tarefas.mjs';
import { importarTarefas } from '../../03-vue/fundamentos/importar-tarefas.mjs';
import { selecionarTarefas } from '../../03-vue/fundamentos/selecionar-tarefas.mjs';
import { resumirTarefas } from '../../03-vue/pinia/resumo-tarefas.mjs';
import { lerFiltroDaUrl, atualizarFiltroDaUrl } from '../../03-vue/vue-router/parametros-url.mjs';

test('fluxo do desafio integra edicao, conclusao, rota, resumo e ida e volta JSON', () => {
  const congelar = lista => Object.freeze(lista.map(Object.freeze));
  const inicial = congelar([]);
  const criada = congelar(adicionarTarefa(adicionarTarefa(inicial, 20, ' Estudar PHP '), 3, 'Revisar JS'));
  const renomeada = congelar(renomearTarefa(criada, 20, 'Revisar PHP'));
  const concluida = congelar(concluirTarefa(renomeada, 20));
  const rota = atualizarFiltroDaUrl(new URLSearchParams('tag=estudo'), 'pendentes');
  const vista = selecionarTarefas(concluida, { estado: lerFiltroDaUrl(rota), termo: 'revisar', direcao: 'desc' });
  assert.deepEqual(vista.itens.map(t => t.id), [3]);
  assert.deepEqual(resumirTarefas(concluida), { total: 2, pendentes: 1, concluidas: 1 });
  const restaurada = congelar(importarTarefas([], exportarTarefas(concluida)));
  assert.deepEqual(restaurada, concluida);
  assert.deepEqual(removerTarefa(restaurada, 20).map(t => t.id), [3]);
  assert.throws(() => importarTarefas(restaurada, exportarTarefas(criada)), TypeError);
  assert.equal(criada[0].titulo, 'Estudar PHP');
  assert.equal(renomeada[0].concluida, false);
  assert.equal(restaurada.length, 2);
  assert.deepEqual(inicial, []);
});

test('sequencias reproduziveis preservam imutabilidade, IDs e roundtrip entre operacoes', () => {
  let semente = 20261202;
  const sortear = limite => {
    semente = (Math.imul(semente, 1664525) + 1013904223) >>> 0;
    return semente % limite;
  };
  const congelar = lista => Object.freeze(lista.map(Object.freeze));
  let tarefas = congelar([]);
  let proximoId = 1;
  const executadas = new Set();
  for (let passo = 0; passo < 1000; passo += 1) {
    const anterior = tarefas;
    const snapshot = JSON.stringify(anterior);
    const operacao = tarefas.length ? sortear(5) : 0;
    const alvo = tarefas.length ? tarefas[sortear(tarefas.length)] : null;
    executadas.add(operacao);
    if (operacao === 0) tarefas = adicionarTarefa(tarefas, proximoId++, `  Tarefa ${passo}  `);
    else if (operacao === 1) tarefas = renomearTarefa(tarefas, alvo.id, `  Nome ${passo}  `);
    else if (operacao === 2) tarefas = alterarConclusao(tarefas, alvo.id, !alvo.concluida);
    else if (operacao === 3) tarefas = removerTarefa(tarefas, alvo.id);
    else assert.throws(() => adicionarTarefa(tarefas, alvo.id, 'Duplicada'), RangeError);

    assert.equal(JSON.stringify(anterior), snapshot, `Mutacao na etapa ${passo}`);
    assert.deepEqual(importarTarefas([], exportarTarefas(tarefas)), tarefas, `Roundtrip na etapa ${passo}`);
    const resumo = resumirTarefas(tarefas);
    assert.equal(resumo.pendentes + resumo.concluidas, resumo.total);
    assert.equal(new Set(tarefas.map(tarefa => tarefa.id)).size, tarefas.length);
    tarefas = congelar(tarefas);
  }
  assert.deepEqual([...executadas].sort(), [0, 1, 2, 3, 4]);
});

test('edicoes usam o id solicitado mesmo com metodos de lista personalizados', () => {
  const lista = adicionarTarefa(adicionarTarefa([], 1, 'A'), 2, 'B');
  lista.findIndex = () => 0;
  lista.map = () => [];
  for (const resultado of [concluirTarefa(lista, 2), alterarConclusao(lista, 2, true)]) {
    assert.equal(resultado[0], lista[0]);
    assert.equal(resultado[1].concluida, true);
  }
  assert.equal(renomearTarefa(lista, 2, 'C')[1].titulo, 'C');
  assert.equal(lista[1].titulo, 'B');
});
