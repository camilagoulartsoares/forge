import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';

// Exportacao do contrato publico: metadados locais nao acompanham o arquivo.
export function exportarTarefas(tarefas) {
  validarTarefas(tarefas);
  // Cria um Array comum pelos indices validados, sem map/species da origem.
  const registros = new Array(tarefas.length);
  for (let indice = 0; indice < tarefas.length; indice += 1) {
    const { id, titulo, concluida } = tarefas[indice];
    registros[indice] = { id, titulo, concluida };
  }
  return JSON.stringify(registros, null, 2);
}
