import { test } from 'node:test';
import assert from 'node:assert/strict';
import { validarTarefas } from './validar-tarefas.mjs';

test('valida sem copiar ou alterar a lista', () => {
  const lista = Object.freeze([Object.freeze({ id: 1, titulo: 'A', concluida: false })]);
  assert.equal(validarTarefas(lista), lista);
  assert.deepEqual(validarTarefas([]), []);
});

test('rejeita listas esparsas, itens nao objetos e ids repetidos', () => {
  for (const lista of [null, {}, new Array(1), [undefined], [null], [[]], [false]]) {
    assert.throws(() => validarTarefas(lista), /Resposta de tarefas invalida/);
  }
  const tarefa = { id: 1, titulo: 'A', concluida: false };
  assert.throws(() => validarTarefas([tarefa, tarefa]), /duplicados/);
});

test('aplica ao titulo recebido o mesmo contrato usado no formulario', () => {
  for (const titulo of ['a'.repeat(121), '😀'.repeat(61), '\uD800', ' ']) {
    assert.throws(() => validarTarefas([{ id: 1, titulo, concluida: false }]), TypeError);
  }
  assert.equal(validarTarefas([{ id: 1, titulo: '😀'.repeat(60), concluida: true }]).length, 1);
});

test('campos obrigatorios devem ser proprios e enumeraveis como no JSON', () => {
  const valida = { id: 1, titulo: 'Estudar', concluida: false };
  assert.throws(() => validarTarefas([Object.create(valida)]), TypeError);
  for (const campo of Object.keys(valida)) {
    const tarefa = { ...valida };
    Object.defineProperty(tarefa, campo, { enumerable: false });
    assert.throws(() => validarTarefas([tarefa]), TypeError);
  }
  assert.equal(validarTarefas([valida])[0], valida);
});

test('nao executa getters de campos obrigatorios durante a validacao', () => {
  for (const campo of ['id', 'titulo', 'concluida']) {
    let leituras = 0;
    const tarefa = { id: 1, titulo: 'A', concluida: false };
    Object.defineProperty(tarefa, campo, { enumerable: true, get() { leituras += 1; return { id: 1, titulo: 'A', concluida: false }[campo]; } });
    assert.throws(() => validarTarefas([tarefa]), TypeError);
    assert.equal(leituras, 0);
  }
});

test('valida valores dos descritores sem executar traps de leitura da tarefa', () => {
  const tarefa = new Proxy({ id: 1, titulo: 'A', concluida: false }, {
    get() { throw new Error('Nao ler propriedades diretamente'); },
  });
  assert.equal(validarTarefas([tarefa])[0], tarefa);
});

test('valida indices reais sem confiar em iterador ou getter do array', () => {
  const valida = { id: 1, titulo: 'A', concluida: false };
  const mentirosa = [null];
  mentirosa[Symbol.iterator] = function* () { yield valida; };
  assert.throws(() => validarTarefas(mentirosa), TypeError);
  const acessora = [];
  Object.defineProperty(acessora, 0, { enumerable: true, get() { throw new Error('Nao executar'); } });
  assert.throws(() => validarTarefas(acessora), TypeError);
  const esparsa = new Array(1);
  Object.setPrototypeOf(esparsa, { 0: valida, [Symbol.iterator]: Array.prototype[Symbol.iterator] });
  assert.throws(() => validarTarefas(esparsa), TypeError);
});
