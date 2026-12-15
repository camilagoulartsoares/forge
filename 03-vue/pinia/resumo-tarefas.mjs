import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';

// Getter puro: nao armazena um segundo estado mutavel para as contagens.
export function resumirTarefas(tarefas) {
  validarTarefas(tarefas);
  let concluidas = 0;
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    concluidas += Number(tarefas[indice].concluida);
  }
  return { total: tarefas.length, pendentes: tarefas.length - concluidas, concluidas };
}
