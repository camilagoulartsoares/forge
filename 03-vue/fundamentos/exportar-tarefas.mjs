import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';

// Exportacao do contrato publico: metadados locais nao acompanham o arquivo.
export function exportarTarefas(tarefas) {
  validarTarefas(tarefas);
  // Cria um Array comum pelos indices validados, sem map/species da origem.
  const registros = Array.from({ length: tarefas.length }, (_, indice) => {
    const { id, titulo, concluida } = tarefas[indice];
    return { id, titulo, concluida };
  });
  return JSON.stringify(registros, null, 2);
}
