export const estadosDeTarefa = Object.freeze(['todas', 'pendentes', 'concluidas']);

const estadosValidos = new Set(estadosDeTarefa);

export const estadoValido = (valor) => typeof valor === 'string' && estadosValidos.has(valor);
