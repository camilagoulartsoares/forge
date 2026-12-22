import { test } from 'node:test';
import assert from 'node:assert/strict';
import { ordenarTarefas } from './ordenar-tarefas.mjs';

const tarefas = Object.freeze([
  Object.freeze({ id: 3, titulo: 'Beta', criadaEm: '2026-01-01T00:00:00.000Z' }),
  Object.freeze({ id: 2, titulo: 'alfa', criadaEm: '2026-01-02T00:00:00.000Z' }),
  Object.freeze({ id: 1, titulo: 'Alfa', criadaEm: '2026-01-01T00:00:00.000Z' }),
]);

test('ordena por titulo e desempata pelo identificador', () => {
  assert.deepEqual(ordenarTarefas(tarefas).map((t) => t.id), [1, 2, 3]);
});

test('ordena sequencias numericas do titulo sem tratar o digito como texto', () => {
  const numeradas = Object.freeze([
    Object.freeze({ id: 1, titulo: 'Tarefa 10' }),
    Object.freeze({ id: 3, titulo: 'Tarefa 2' }),
    Object.freeze({ id: 2, titulo: 'Tarefa 2' }),
  ]);
  assert.deepEqual(ordenarTarefas(numeradas).map((t) => t.id), [2, 3, 1]);
  assert.deepEqual(ordenarTarefas(numeradas, 'titulo', 'desc').map((t) => t.id), [1, 2, 3]);
});

test('ordena por data UTC e desempata pelo identificador', () => {
  assert.deepEqual(ordenarTarefas(tarefas, 'data').map((t) => t.id), [1, 3, 2]);
});

test('aceita epoch e datas anteriores sem confundir timestamp zero com ausencia', () => {
  const historicas = Object.freeze([
    Object.freeze({ id: 8, criadaEm: '1970-01-01T00:00:00.000Z' }),
    Object.freeze({ id: 4, criadaEm: '1970-01-01T00:00:00.001Z' }),
    Object.freeze({ id: 2, criadaEm: '1969-12-31T23:59:59.999Z' }),
  ]);
  assert.deepEqual(ordenarTarefas(historicas, 'data').map(t => t.id), [2, 8, 4]);
});

test('preserva a origem e aceita vazio ou um item', () => {
  assert.deepEqual(ordenarTarefas([]), []);
  assert.deepEqual(ordenarTarefas([tarefas[0]]), [tarefas[0]]);
  const resultado = ordenarTarefas(tarefas);
  assert.notEqual(resultado, tarefas);
  assert.equal(tarefas[0].id, 3);
  assert.equal(resultado[0], tarefas[2]);
});

test('rejeita criterios desconhecidos inclusive nomes herdados', () => {
  assert.throws(() => ordenarTarefas(tarefas, 'outro'), RangeError);
  assert.throws(() => ordenarTarefas(tarefas, 'toString'), RangeError);
});

test('nao aceita criterios convertidos implicitamente para string', () => {
  for (const criterio of [['titulo'], { toString: () => 'data' }, null, 1]) {
    assert.throws(() => ordenarTarefas(tarefas, criterio), RangeError);
  }
});

test('rejeita datas ausentes, impossiveis ou sem normalizacao mesmo em lista unitaria', () => {
  for (const criadaEm of [undefined, null, 123, '2026-02-30T00:00:00.000Z',
    '2026-01-01', '2026-01-01T00:00:00Z', '2026-01-01T01:00:00.000+01:00']) {
    assert.throws(() => ordenarTarefas([{ id: 1, criadaEm }], 'data'), TypeError);
  }
  assert.equal(ordenarTarefas([{ id: 1, criadaEm: '2024-02-29T00:00:00.000Z' }], 'data').length, 1);
  assert.equal(ordenarTarefas([{ id: 1, titulo: 'Sem data' }]).length, 1);
});

test('inverte criterio sem inverter desempate por id e sem mutar origem', () => {
  assert.deepEqual(ordenarTarefas(tarefas, 'titulo', 'desc').map(t => t.id), [3, 1, 2]);
  assert.deepEqual(ordenarTarefas(tarefas, 'data', 'desc').map(t => t.id), [2, 1, 3]);
  assert.deepEqual(tarefas.map(t => t.id), [3, 2, 1]);
  for (const direcao of ['DESC', 'outra', null, ['asc']]) {
    assert.throws(() => ordenarTarefas([], 'titulo', direcao), RangeError);
  }
});

test('nao converte titulos ou identificadores invalidos silenciosamente', () => {
  for (const tarefa of [{ id: 1, titulo: 12 }, { id: '1', titulo: 'A' }, { id: 0, titulo: 'A' }]) {
    assert.throws(() => ordenarTarefas([tarefa]), TypeError);
  }
  assert.throws(() => ordenarTarefas([{ id: 1, titulo: 'A' }, { id: 1, titulo: 'B' }]), TypeError);
  assert.throws(() => ordenarTarefas(new Array(1)), TypeError);
});

test('ordena os indices proprios sem usar o iterador da origem', () => {
  const tarefas = [{ id: 1, titulo: 'B' }, { id: 2, titulo: 'A' }];
  tarefas[Symbol.iterator] = function* () { yield { id: 3, titulo: 'C' }; };
  assert.deepEqual(ordenarTarefas(tarefas).map(tarefa => tarefa.id), [2, 1]);
  delete tarefas[0];
  assert.throws(() => ordenarTarefas(tarefas), TypeError);
});

test('le cada data uma vez antes de ordenar', () => {
  let leituras = 0;
  const tarefa = { id: 1, get criadaEm() { leituras += 1; return '2026-01-01T00:00:00.000Z'; } };
  ordenarTarefas([tarefa, tarefas[0]], 'data');
  assert.equal(leituras, 1);
});

test('nao rele as chaves durante as comparacoes', () => {
  let leituras = 0;
  const primeira = { id: 5, get titulo() { return ++leituras === 1 ? 'A' : 'Z'; } };
  assert.equal(ordenarTarefas([primeira, tarefas[0]])[0], primeira);
  assert.equal(leituras, 1);
});
