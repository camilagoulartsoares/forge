import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

export function concluirTarefa(tarefas, id) {
  validarTarefas(tarefas);
  if (!identificadorValido(id)) throw new TypeError('Identificador invalido.');
  const indice = Array.prototype.findIndex.call(tarefas, tarefa => tarefa.id === id);
  if (indice === -1) throw new RangeError('Tarefa nao encontrada.');
  if (tarefas[indice].concluida) return tarefas;
  return Array.from({ length: tarefas.length }, (_, posicao) => {
    const tarefa = tarefas[posicao];
    return posicao === indice ? { ...tarefa, concluida: true } : tarefa;
  });
}
