import test from 'node:test';
import assert from 'node:assert/strict';
import { paginarTarefas } from './paginar-tarefas.mjs';

const tarefas = Array.from({ length: 5 }, (_, indice) => ({ id: indice + 1, titulo: `Tarefa ${indice}`, concluida: indice === 0 }));
test('pagina depois de filtrar e informa totais e ultima pagina parcial', () => {
  const opcoes = { estado: 'pendentes', tamanho: 3 };
  const primeira = paginarTarefas(tarefas, opcoes);
  assert.deepEqual(primeira.itens.map(t => t.id), [2, 3, 4]);
  assert.equal(primeira.total, 5);
  assert.equal(primeira.encontradas, 4);
  assert.equal(primeira.paginas, 2);
  assert.deepEqual(paginarTarefas(tarefas, { ...opcoes, pagina: 2 }).itens.map(t => t.id), [5]);
  assert.deepEqual(paginarTarefas(tarefas, { pagina: Number.MAX_SAFE_INTEGER }).itens, []);
  assert.equal(paginarTarefas([]).paginas, 0);
});
test('pagina distante evita overflow ao calcular o limite da fatia', () => {
  const resultado = paginarTarefas(tarefas, { pagina: Number.MAX_SAFE_INTEGER, tamanho: 100 });
  assert.deepEqual(resultado.itens, []);
  assert.equal(resultado.pagina, Number.MAX_SAFE_INTEGER);
});

test('rejeita limites invalidos sem coercao', () => {
  for (const pagina of [0, -1, 1.5, '1', Infinity]) assert.throws(() => paginarTarefas([], { pagina }), RangeError);
  for (const tamanho of [0, 101, 1.5, '20', NaN]) assert.throws(() => paginarTarefas([], { tamanho }), RangeError);
});

test('desempata por id entre paginas depois de pesquisar e ordenar em ordem decrescente', () => {
  const lista = [
    { id: 4, titulo: 'Acao 2', concluida: false },
    { id: 3, titulo: 'Outro', concluida: false },
    { id: 2, titulo: 'Ação 2', concluida: false },
    { id: 1, titulo: 'Acao 10', concluida: false },
  ];
  const opcoes = { termo: 'acao', direcao: 'desc', tamanho: 2 };
  const primeira = paginarTarefas(lista, opcoes);
  const segunda = paginarTarefas(lista, { ...opcoes, pagina: 2 });
  assert.deepEqual(primeira.itens.map(t => t.id), [1, 2]);
  assert.deepEqual(segunda.itens.map(t => t.id), [4]);
  assert.equal(segunda.encontradas, 3);
  assert.equal(segunda.paginas, 2);
});
