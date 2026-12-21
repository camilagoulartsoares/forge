import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';
import { validarTitulo } from '../formularios/validar-titulo.mjs';
import { identificadorValido } from './identificador.mjs';

export function renomearTarefa(tarefas, id, titulo) {
  validarTarefas(tarefas);
  const validacao = validarTitulo(titulo);
  if (!identificadorValido(id) || !validacao.valido) throw new TypeError('Renomeacao invalida.');
  const indice = Array.prototype.findIndex.call(tarefas, tarefa => tarefa.id === id);
  if (indice < 0) throw new RangeError('Tarefa nao encontrada.');
  if (tarefas[indice].titulo === validacao.titulo) return tarefas;
  return Array.from({ length: tarefas.length }, (_, posicao) => {
    const tarefa = tarefas[posicao];
    return posicao === indice ? { ...tarefa, titulo: validacao.titulo } : tarefa;
  });
}
