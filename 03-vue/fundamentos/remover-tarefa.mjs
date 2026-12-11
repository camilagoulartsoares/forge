import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

export function removerTarefa(tarefas, id) {
  validarTarefas(tarefas);
  if (!identificadorValido(id)) throw new TypeError('Identificador invalido.');
  const indice = tarefas.findIndex(tarefa => tarefa.id === id);
  if (indice < 0) throw new RangeError('Tarefa nao encontrada.');
  const restantes = tarefas.slice();
  restantes.splice(indice, 1);
  return restantes;
}
