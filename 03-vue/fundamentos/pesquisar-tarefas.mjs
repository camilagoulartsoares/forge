const normalizar = (texto) => texto.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('pt-BR');

export function pesquisarTarefas(tarefas, consulta) {
  if (typeof consulta !== 'string') {
    throw new TypeError('Consulta deve ser textual.');
  }
  if (!Array.isArray(tarefas)) throw new TypeError('Lista de tarefas invalida.');
  const termos = [...new Set(normalizar(consulta).trim().split(/\s+/).filter(Boolean))];
  const encontradas = [];
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const tarefa = Object.hasOwn(tarefas, indice) ? tarefas[indice] : null;
    const titulo = tarefa?.titulo;
    if (typeof titulo !== 'string') throw new TypeError('Titulo deve ser textual.');
    const normalizado = termos.length ? normalizar(titulo) : '';
    if (termos.every(termo => normalizado.includes(termo))) encontradas.push(tarefa);
  }
  return encontradas;
}
