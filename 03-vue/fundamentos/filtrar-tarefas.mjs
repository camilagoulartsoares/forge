import { estadoValido } from './estados.mjs';

export function filtrarTarefas(tarefas, estado = 'todas') {
  if (!estadoValido(estado)) {
    throw new RangeError('Estado de filtro desconhecido.');
  }

  if (!Array.isArray(tarefas)) throw new TypeError('Lista de tarefas invalida.');
  const filtradas = [];
  const incluirConcluidas = estado === 'todas' || estado === 'concluidas';
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const tarefa = Object.hasOwn(tarefas, indice) ? tarefas[indice] : null;
    const concluida = tarefa?.concluida;
    if (typeof concluida !== 'boolean') {
      throw new TypeError('Estado de conclusao invalido.');
    }
    if (incluirConcluidas ? (estado === 'todas' || concluida) : !concluida) filtradas.push(tarefa);
  }
  return filtradas;
}
