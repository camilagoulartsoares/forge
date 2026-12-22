import { selecionarTarefas } from './selecionar-tarefas.mjs';

export function paginarTarefas(tarefas, { pagina = 1, tamanho = 20, ...filtros } = {}) {
  if (!Number.isSafeInteger(pagina) || pagina < 1
    || !Number.isSafeInteger(tamanho) || tamanho < 1 || tamanho > 100) {
    throw new RangeError('Pagina deve ser positiva e tamanho deve estar entre 1 e 100.');
  }
  const selecao = selecionarTarefas(tarefas, filtros);
  const paginas = Math.ceil(selecao.encontradas / tamanho);
  const inicio = (pagina - 1) * tamanho;
  const itens = inicio >= selecao.encontradas ? [] : selecao.itens.slice(inicio, inicio + tamanho);
  return { ...selecao, itens, pagina, tamanho, paginas };
}
