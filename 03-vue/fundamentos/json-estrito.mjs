// Gramatica pelo parser nativo; verificacoes adicionais para interoperabilidade PHP/JS.
export function decodificarJson(texto) {
  if (typeof texto !== 'string') throw new TypeError('Esperado texto JSON.');
  const resultado = JSON.parse(texto);
  const pilha = [];
  for (let posicao = 0; posicao < texto.length; posicao += 1) {
    const caractere = texto[posicao];
    if (caractere === '{' || caractere === '[') {
      pilha.push(caractere === '{' ? new Set() : null);
      if (pilha.length >= 512) throw new SyntaxError('JSON excede o limite de aninhamento.');
    } else if (caractere === '}' || caractere === ']') {
      pilha.pop();
    } else if (caractere === '"') {
      const inicio = posicao++;
      while (texto[posicao] !== '"') posicao += texto[posicao] === '\\' ? 2 : 1;
      const chaves = pilha[pilha.length - 1];
      if (!chaves) continue;
      let proximo = posicao + 1;
      while (proximo < texto.length && ' \t\r\n'.includes(texto[proximo])) proximo += 1;
      if (texto[proximo] === ':') {
        const chave = JSON.parse(texto.slice(inicio, posicao + 1));
        if (/[\uD800-\uDBFF](?![\uDC00-\uDFFF])|(?<![\uD800-\uDBFF])[\uDC00-\uDFFF]/u.test(chave)) {
          throw new SyntaxError('Surrogate Unicode isolado.');
        }
        if (chave.startsWith('\0')) throw new SyntaxError('Chave JSON iniciada por NUL.');
        if (chaves.has(chave)) throw new SyntaxError('Chave JSON duplicada.');
        chaves.add(chave);
      }
    }
  }
  const pendentes = [resultado];
  while (pendentes.length) {
    const valor = pendentes.pop();
    if (typeof valor === 'number' && !Number.isFinite(valor)) throw new SyntaxError('Numero fora do intervalo finito.');
    if (typeof valor === 'string') {
      if (/[\uD800-\uDFFF]/u.test(valor)) throw new SyntaxError('Surrogate Unicode isolado.');
    } else if (valor !== null && typeof valor === 'object') {
      for (const chave of Object.keys(valor)) pendentes.push(chave, valor[chave]);
    }
  }
  return resultado;
}
