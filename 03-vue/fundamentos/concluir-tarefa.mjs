import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

export function concluirTarefa(tarefas, id) {
  validarTarefas(tarefas);
  if (!identificadorValido(id)) throw new TypeError('Identificador invalido.');
  const indice = tarefas.findIndex(tarefa => tarefa.id === id);
  if (indice === -1) throw new RangeError('Tarefa nao encontrada.');
  if (tarefas[indice].concluida) return tarefas;
  return tarefas.map((tarefa, i) => i === indice ? { ...tarefa, concluida: true } : tarefa);
}
