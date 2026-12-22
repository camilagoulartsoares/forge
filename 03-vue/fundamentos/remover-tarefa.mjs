import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

export function removerTarefa(tarefas, id) {
  validarTarefas(tarefas);
  if (!identificadorValido(id)) throw new TypeError('Identificador invalido.');
  let indiceAlvo = -1;
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    if (tarefas[indice].id === id) {
      indiceAlvo = indice;
      break;
    }
  }
  if (indiceAlvo < 0) throw new RangeError('Tarefa nao encontrada.');
  const restantes = new Array(tarefas.length - 1);
  for (let origem = 0, destino = 0; origem < tarefas.length; origem += 1) {
    if (origem !== indiceAlvo) restantes[destino++] = tarefas[origem];
  }
  return restantes;
}
