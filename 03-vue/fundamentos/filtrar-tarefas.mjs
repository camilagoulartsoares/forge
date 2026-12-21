import { estadoValido } from './estados.mjs';

export function filtrarTarefas(tarefas, estado = 'todas') {
  if (!estadoValido(estado)) {
    throw new RangeError('Estado de filtro desconhecido.');
  }

  if (!Array.isArray(tarefas)) throw new TypeError('Lista de tarefas invalida.');
  const filtradas = [];
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const tarefa = Object.hasOwn(tarefas, indice) ? tarefas[indice] : null;
    const concluida = tarefa?.concluida;
    if (typeof concluida !== 'boolean') {
      throw new TypeError('Estado de conclusao invalido.');
    }
    if (estado === 'todas' || concluida === (estado === 'concluidas')) filtradas.push(tarefa);
  }
  return filtradas;
}
