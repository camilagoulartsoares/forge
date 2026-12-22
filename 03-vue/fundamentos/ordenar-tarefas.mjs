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
    const id = tarefa?.id;
    if (typeof tarefa !== 'object' || !identificadorValido(id) || ids.has(id)) {
      throw new TypeError('Campos de ordenacao invalidos.');
    }
    ids.add(id);
    const titulo = criterio === 'titulo' ? tarefa.titulo : undefined;
    if (criterio === 'titulo' && typeof titulo !== 'string') throw new TypeError('Campos de ordenacao invalidos.');
    itens.push({ tarefa, id, titulo });
  }

  if (criterio === 'data') {
    for (const item of itens) {
      const data = item.tarefa.criadaEm;
      if (typeof data !== 'string' || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/.test(data)) {
        throw new TypeError('Data deve usar UTC ISO valida com milissegundos.');
      }
      item.criadaEm = data;
      const instante = new Date(data);
      if (!Number.isFinite(instante.getTime()) || instante.toISOString() !== data) {
        throw new TypeError('Data deve usar UTC ISO valida com milissegundos.');
      }
    }
  }

  itens.sort((a, b) => {
    const resultado = criterio === 'data'
      ? (a.criadaEm < b.criadaEm ? -1 : a.criadaEm > b.criadaEm ? 1 : 0)
      : criterios[criterio](a, b);
    return (direcao === 'desc' ? -1 : 1) * resultado || a.id - b.id;
  });
  return itens.map(item => item.tarefa);
}
