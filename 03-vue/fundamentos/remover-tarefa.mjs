import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

export function removerTarefa(tarefas, id) {
  validarTarefas(tarefas);
  if (!identificadorValido(id)) throw new TypeError('Identificador invalido.');
  const restantes = [];
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const tarefa = tarefas[indice];
    if (tarefa.id !== id) restantes.push(tarefa);
  }
  if (restantes.length === tarefas.length) throw new RangeError('Tarefa nao encontrada.');
  return restantes;
}
