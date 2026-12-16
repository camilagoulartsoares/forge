import { test } from 'node:test';
import assert from 'node:assert/strict';
import { concluirTarefa } from './concluir-tarefa.mjs';

test('atualiza por id e preserva a origem e referencias nao alteradas', () => {
  const tarefas = Object.freeze([
    Object.freeze({ id: 7, titulo: 'Sete', concluida: false }),
    Object.freeze({ id: 2, titulo: 'Dois', concluida: false }),
  ]);
  const resultado = concluirTarefa(tarefas, 2);
  assert.notEqual(resultado, tarefas);
  assert.equal(resultado[0], tarefas[0]);
  assert.equal(resultado[1].concluida, true);
  assert.equal(tarefas[1].concluida, false);
  assert.equal(concluirTarefa(resultado, 2), resultado);
});

test('recusa identificador ausente duplicado ou invalido sem escolher item arbitrario', () => {
  assert.throws(() => concluirTarefa([], 1), RangeError);
  assert.throws(() => concluirTarefa([
    { id: 1, titulo: 'Um', concluida: false },
    { id: 1, titulo: 'Um', concluida: false },
  ], 1), /duplicado/);
  assert.throws(() => concluirTarefa([{ id: 1 }], 1), TypeError);
  for (const id of ['1', 0, -1, NaN, Number.MAX_SAFE_INTEGER + 1]) {
    assert.throws(() => concluirTarefa([], id), TypeError);
  }
});

test('identificador repetido distante nao e confundido com atualizacao unica', () => {
  const lista = [
    { id: 1, titulo: 'Um', concluida: false },
    { id: 2, titulo: 'Dois', concluida: false },
    { id: 1, titulo: 'Um', concluida: true },
  ];
  assert.throws(() => concluirTarefa(lista, 1), /duplicado/);
  assert.equal(lista[0].concluida, false);
});

test('recusa colecoes e registros malformados antes de procurar o alvo', () => {
  for (const lista of [{ length: 0 }, 'abc', [null], [{ id: 1, titulo: 'Um', concluida: false }, null],
    [{ id: 1, titulo: 'Um', concluida: false }, { id: 0, titulo: 'Zero', concluida: false }],
    [{ id: 1, titulo: 'Um', concluida: false }, { id: 2, titulo: 'Dois', concluida: 'false' }],
    [{ id: 1, titulo: 'Um', concluida: false }, ,]]) {
    assert.throws(() => concluirTarefa(lista, 1), TypeError);
  }
});

test('recusa tarefa com titulo ausente ou invalido mesmo com os demais campos corretos', () => {
  assert.throws(() => concluirTarefa([{ id: 1, concluida: false }], 1), TypeError);
  assert.throws(() => concluirTarefa([{ id: 1, titulo: '', concluida: false }], 1), TypeError);
  assert.throws(() => concluirTarefa([{ id: 1, titulo: '   ', concluida: false }], 1), TypeError);
});

test('nao devolve colecao com IDs duplicados fora do alvo', () => {
  const tarefas = [
    { id: 1, titulo: 'Um', concluida: false },
    { id: 2, titulo: 'Dois', concluida: false },
    { id: 2, titulo: 'Dois', concluida: true },
  ];
  assert.throws(() => concluirTarefa(tarefas, 1), /duplicado/);
  assert.equal(tarefas[0].concluida, false);
});

test('rejeita indice ausente sem acionar getter herdado', () => {
  const tarefas = new Array(1);
  const prototipo = Object.create(Array.prototype, {
    0: { get() { assert.fail('Indice herdado foi lido'); } },
  });
  Object.setPrototypeOf(tarefas, prototipo);
  assert.throws(() => concluirTarefa(tarefas, 1), TypeError);
});
