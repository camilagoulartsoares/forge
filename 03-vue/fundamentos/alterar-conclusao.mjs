import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { identificadorValido } from './identificador.mjs';

// Aplica o estado desejado emitido pelo componente; repetir a intencao e idempotente.
export function alterarConclusao(tarefas, id, concluida) {
  validarTarefas(tarefas);
  if (!identificadorValido(id) || typeof concluida !== 'boolean') throw new TypeError('Intencao invalida.');
  const indice = Array.prototype.findIndex.call(tarefas, tarefa => tarefa.id === id);
  if (indice < 0) throw new RangeError('Tarefa nao encontrada.');
  if (tarefas[indice].concluida === concluida) return tarefas;
  const resultado = new Array(tarefas.length);
  for (let posicao = 0; posicao < tarefas.length; posicao += 1) {
    resultado[posicao] = posicao === indice
      ? { ...tarefas[posicao], concluida }
      : tarefas[posicao];
  }
  return resultado;
}
