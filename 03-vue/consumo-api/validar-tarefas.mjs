import { validarTitulo } from '../formularios/validar-titulo.mjs';
import { identificadorValido } from '../fundamentos/identificador.mjs';

export function validarTarefas(tarefas) {
  if (!Array.isArray(tarefas)) throw new TypeError('Resposta de tarefas invalida.');
  const ids = new Set();
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const item = Object.getOwnPropertyDescriptor(tarefas, indice);
    if (!item?.enumerable || !Object.hasOwn(item, 'value')) throw new TypeError('Resposta de tarefas invalida.');
    const tarefa = item.value;
    if (tarefa === null || typeof tarefa !== 'object' || Array.isArray(tarefa)) {
      throw new TypeError('Resposta de tarefas invalida.');
    }
    const id = Object.getOwnPropertyDescriptor(tarefa, 'id');
    const titulo = Object.getOwnPropertyDescriptor(tarefa, 'titulo');
    const concluida = Object.getOwnPropertyDescriptor(tarefa, 'concluida');
    if (![id, titulo, concluida].every(descritor => descritor?.enumerable && Object.hasOwn(descritor, 'value'))
      || !identificadorValido(id.value)
      || !validarTitulo(titulo.value).valido
      || typeof concluida.value !== 'boolean') {
      throw new TypeError('Resposta de tarefas invalida.');
    }
    if (ids.has(id.value)) throw new TypeError('Resposta contem identificadores de tarefas duplicados.');
    ids.add(id.value);
  }
  return tarefas;
}
