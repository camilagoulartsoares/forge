import { identificadorValido } from './identificador.mjs';

const porTitulo = new Intl.Collator('pt-BR', { sensitivity: 'base', numeric: true });

const criterios = {
  titulo: (a, b) => porTitulo.compare(a.titulo, b.titulo),
  data: (a, b) => (a.criadaEm < b.criadaEm ? -1 : a.criadaEm > b.criadaEm ? 1 : 0),
};

export function ordenarTarefas(tarefas, criterio = 'titulo', direcao = 'asc') {
  if (typeof criterio !== 'string' || !Object.hasOwn(criterios, criterio)) {
    throw new RangeError('Criterio de ordenacao desconhecido.');
  }

  if (direcao !== 'asc' && direcao !== 'desc') throw new RangeError('Direcao de ordenacao desconhecida.');

  if (!Array.isArray(tarefas)) throw new TypeError('Lista de tarefas invalida.');
  const ids = new Set();
  const itens = [];
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const tarefa = Object.hasOwn(tarefas, indice) ? tarefas[indice] : null;
    if (tarefa === null || typeof tarefa !== 'object' || !identificadorValido(tarefa.id)
      || ids.has(tarefa.id) || (criterio === 'titulo' && typeof tarefa.titulo !== 'string')) {
      throw new TypeError('Campos de ordenacao invalidos.');
    }
    ids.add(tarefa.id);
    itens.push(tarefa);
  }

  if (criterio === 'data') {
    for (const tarefa of itens) {
      const data = tarefa.criadaEm;
      if (typeof data !== 'string' || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/.test(data)) {
        throw new TypeError('Data deve usar UTC ISO valida com milissegundos.');
      }
      const instante = new Date(data);
      if (!Number.isFinite(instante.getTime()) || instante.toISOString() !== data) {
        throw new TypeError('Data deve usar UTC ISO valida com milissegundos.');
      }
    }
  }

  return itens.sort((a, b) => (direcao === 'desc' ? -1 : 1) * criterios[criterio](a, b) || a.id - b.id);
}
