import { test } from 'node:test';
import assert from 'node:assert/strict';
import { criarConsultaTarefas } from './consulta-tarefas.mjs';

test('rejeita fonte de dados invalida ao criar a consulta', () => {
  for (const fonte of [null, {}, 'buscar']) {
    assert.throws(() => criarConsultaTarefas(fonte), TypeError);
  }
});

test('cancelamento sem carregamento preserva snapshot e nao realimenta assinantes', async () => {
  const consulta = criarConsultaTarefas(async () => []);
  let notificacoes = 0;
  consulta.assinar(estado => {
    notificacoes += 1;
    // Limita a reentrada para diagnosticar a regressao sem estourar a pilha.
    if (!estado.carregando && notificacoes < 4) consulta.cancelar();
  });
  const inicial = consulta.estado;
  assert.equal(notificacoes, 1);
  consulta.cancelar();
  assert.equal(consulta.estado, inicial);
  assert.equal(notificacoes, 1);
  await consulta.recarregar('A');
  const final = consulta.estado;
  const total = notificacoes;
  consulta.cancelar();
  consulta.descartar();
  assert.equal(consulta.estado, final);
  assert.equal(notificacoes, total);
});

test('resposta antiga nao sobrescreve dados ou carregamento atuais', async () => {
  const pendentes = new Map();
  const consulta = criarConsultaTarefas((url, _request, { signal }) => new Promise((resolve, reject) => {
    pendentes.set(url, { resolve, reject, signal });
  }));
  const a = consulta.recarregar('A');
  const b = consulta.recarregar('B');
  assert.equal(pendentes.get('A').signal.aborted, true);
  pendentes.get('A').reject(new Error('falha antiga'));
  await a;
  assert.equal(consulta.estado.carregando, true);
  assert.equal(consulta.estado.erro, null);
  pendentes.get('B').resolve([{ id: 2, titulo: 'Atual', concluida: false }]);
  await b;
  assert.equal(consulta.estado.dados[0].id, 2);
  assert.equal(consulta.estado.carregando, false);
});

test('cancelamento e descarte impedem alteracoes tardias', async () => {
  let resolver;
  const consulta = criarConsultaTarefas(() => new Promise((resolve) => { resolver = resolve; }));
  const promessa = consulta.recarregar('A');
  consulta.descartar();
  resolver([{ id: 1 }]);
  await promessa;
  assert.deepEqual(consulta.estado.dados, []);
  assert.equal(consulta.estado.carregando, false);
  await assert.rejects(consulta.recarregar('B'), /descartada/);
});

test('instancias sao isoladas e uma nova tentativa limpa o erro', async () => {
  let falhar = true;
  const consulta = criarConsultaTarefas(async () => {
    if (falhar) throw new Error('offline');
    return [{ id: 1, titulo: 'Tarefa', concluida: false }];
  });
  const outra = criarConsultaTarefas();
  await consulta.recarregar('A');
  assert.match(consulta.estado.erro.message, /offline/);
  falhar = false;
  await consulta.recarregar('A');
  assert.equal(consulta.estado.erro, null);
  assert.equal(Object.isFrozen(consulta.estado.dados[0]), true);
  assert.deepEqual(outra.estado.dados, []);
});

test('fonte injetada invalida nao publica dados no estado', async () => {
  const consulta = criarConsultaTarefas(async () => [null]);
  await consulta.recarregar('A');
  assert.deepEqual(consulta.estado.dados, []);
  assert.match(consulta.estado.erro.message, /Resposta de tarefas invalida/);
  assert.equal(consulta.estado.carregando, false);
});

test('notifica snapshots e permite remover assinantes sem polling', async () => {
  const consulta = criarConsultaTarefas(async () => [{ id: 1, titulo: 'A', concluida: false }]);
  const snapshots = [];
  const remover = consulta.assinar((estado) => snapshots.push([estado.carregando, estado.dados.length]));
  await consulta.recarregar('A');
  assert.deepEqual(snapshots, [[false, 0], [true, 0], [true, 1], [false, 1]]);
  remover();
  consulta.cancelar();
  assert.equal(snapshots.length, 4);
  assert.throws(() => consulta.assinar(null), TypeError);
  consulta.descartar();
  assert.throws(() => consulta.assinar(() => {}), /descartada/);
});

test('falha de um assinante nao interrompe consulta nem outros assinantes', async () => {
  const original = console.error;
  const erros = [];
  console.error = (...args) => erros.push(args);
  try {
    const consulta = criarConsultaTarefas(async () => []);
    consulta.assinar(() => { throw new Error('interface falhou'); });
    let atualizacoes = 0;
    consulta.assinar(() => { atualizacoes += 1; });
    await consulta.recarregar('A');
    assert.equal(consulta.estado.erro, null);
    assert.equal(consulta.estado.carregando, false);
    assert.ok(atualizacoes > 1);
    assert.ok(erros.length > 0);
  } finally {
    console.error = original;
  }
});

test('assinante pode cancelar ou descartar antes de iniciar a requisicao', async () => {
  for (const acao of ['cancelar', 'descartar']) {
    let chamadas = 0;
    const consulta = criarConsultaTarefas(async () => { chamadas += 1; return []; });
    consulta.assinar((estado) => { if (estado.carregando) consulta[acao](); });
    await consulta.recarregar('A');
    assert.equal(chamadas, 0);
    assert.equal(consulta.estado.carregando, false);
  }
});

test('notificacao reentrante nao repete o novo estado para assinantes seguintes', async () => {
  const consulta = criarConsultaTarefas(async () => []);
  consulta.assinar((estado) => { if (estado.carregando) consulta.cancelar(); });
  const estados = [];
  consulta.assinar((estado) => estados.push(estado.carregando));
  await consulta.recarregar('A');
  assert.deepEqual(estados, [false, false]);
});

test('nova consulta iniciada no abort mantem seu controlador', async () => {
  const pendentes = new Map();
  let reentrada;
  const consulta = criarConsultaTarefas((url, _request, { signal }) => new Promise((resolve) => {
    pendentes.set(url, { signal, resolve });
    if (url === 'primeira') signal.addEventListener('abort', () => {
      reentrada = consulta.recarregar('reentrada');
    }, { once: true });
  }));
  const primeira = consulta.recarregar('primeira');
  const segunda = consulta.recarregar('segunda');
  consulta.cancelar();
  assert.equal(pendentes.get('reentrada').signal.aborted, true);
  for (const { resolve } of pendentes.values()) resolve([]);
  await Promise.all([primeira, segunda, reentrada]);
});

test('cancelamento nao encerra carregamento iniciado pelo callback de abort', async () => {
  const pendentes = new Map();
  let reentrada;
  const consulta = criarConsultaTarefas((url, _request, { signal }) => new Promise((resolve) => {
    pendentes.set(url, { signal, resolve });
    if (url === 'primeira') signal.addEventListener('abort', () => {
      reentrada = consulta.recarregar('reentrada');
    }, { once: true });
  }));
  const primeira = consulta.recarregar('primeira');
  consulta.cancelar();
  assert.equal(consulta.estado.carregando, true);
  pendentes.get('primeira').resolve([]);
  pendentes.get('reentrada').resolve([]);
  await Promise.all([primeira, reentrada]);
  assert.equal(consulta.estado.carregando, false);
});

test('cancelar ou recarregar nao aborta requisicoes ja encerradas', async () => {
  const sinais = [];
  const consulta = criarConsultaTarefas(async (_url, _requisitar, { signal }) => {
    sinais.push(signal);
    return [];
  });
  await consulta.recarregar('/primeira');
  await consulta.recarregar('/segunda');
  consulta.cancelar();
  consulta.descartar();
  assert.deepEqual(sinais.map(sinal => sinal.aborted), [false, false]);
});

test('cancelamento antigo de assinatura nao remove uma nova assinatura do mesmo callback', async () => {
  const consulta = criarConsultaTarefas(async () => []);
  let chamadas = 0;
  const callback = () => { chamadas += 1; };
  const antiga = consulta.assinar(callback);
  antiga();
  const atual = consulta.assinar(callback);
  antiga();
  const antes = chamadas;
  await consulta.recarregar('/tarefas');
  assert.ok(chamadas > antes);
  atual();
  const depois = chamadas;
  consulta.cancelar();
  assert.equal(chamadas, depois);
});

test('rejeicao assincrona de assinante e diagnosticada sem falhar a consulta', async (t) => {
  const erros = [];
  t.mock.method(console, 'error', (...args) => erros.push(args));
  const consulta = criarConsultaTarefas(async () => []);
  consulta.assinar(async () => { await Promise.resolve(); throw new Error('Falha assincrona'); });
  await consulta.recarregar('/tarefas');
  await new Promise(setImmediate);
  assert.equal(consulta.estado.erro, null);
  assert.equal(consulta.estado.carregando, false);
  assert.ok(erros.some(([, erro]) => erro.message === 'Falha assincrona'));
});

test('copia publica so o contrato e nao aciona getters de metadados', async () => {
  let leituras = 0;
  const tarefa = {
    get extra() { leituras += 1; this.id = 0; return 'meta'; },
    id: 1,
    titulo: 'A',
    concluida: false,
    nota: 'local',
  };
  const consulta = criarConsultaTarefas(async () => [tarefa]);
  await consulta.recarregar('/tarefas');
  assert.equal(leituras, 0);
  assert.equal(tarefa.id, 1);
  assert.equal(consulta.estado.erro, null);
  assert.deepEqual(consulta.estado.dados, [{ id: 1, titulo: 'A', concluida: false }]);
});
test('getter alheio nao reentra na consulta durante a copia', async () => {
  let reentradas = 0;
  let consulta;
  consulta = criarConsultaTarefas(async (url) => {
    if (url === 'nova') reentradas += 1;
    return [{
      get extra() { consulta.recarregar('nova'); return 'meta'; },
      id: 1,
      titulo: 'Antiga',
      concluida: false,
    }];
  });
  await consulta.recarregar('antiga');
  await new Promise(setImmediate);
  assert.equal(reentradas, 0);
  assert.equal(consulta.estado.erro, null);
  assert.equal(consulta.estado.dados[0].id, 1);
  assert.equal(consulta.estado.dados[0].titulo, 'Antiga');
});

test('cancelar libera a promessa de recarregar mesmo se buscar ignora signal', { timeout: 1000 }, async () => {
  const consulta = criarConsultaTarefas(() => new Promise(() => {}));
  const pendente = consulta.recarregar('/tarefas');
  consulta.cancelar();
  await pendente;
  assert.equal(consulta.estado.carregando, false);
  assert.equal(consulta.estado.erro, null);
});

test('falha ao atualizar preserva o ultimo snapshot valido e permite recuperar', async () => {
  const fonte = [{ id: 1, titulo: 'Primeira', concluida: false }];
  const erro = new Error('Offline');
  let rodada = 0;
  const consulta = criarConsultaTarefas(async () => {
    rodada += 1;
    if (rodada === 2) throw erro;
    return fonte;
  });
  await consulta.recarregar('/tarefas');
  const primeiro = consulta.estado;
  fonte[0].titulo = 'Atualizada';
  await consulta.recarregar('/tarefas');
  assert.equal(consulta.estado.dados, primeiro.dados);
  assert.equal(consulta.estado.dados[0].titulo, 'Primeira');
  assert.equal(consulta.estado.erro, erro);
  assert.equal(consulta.estado.carregando, false);
  await consulta.recarregar('/tarefas');
  assert.equal(consulta.estado.erro, null);
  assert.equal(consulta.estado.dados[0].titulo, 'Atualizada');
  assert.equal(primeiro.dados[0].titulo, 'Primeira');
  consulta.descartar();
});

test('rejeicoes sem objeto Error continuam visiveis como falhas', async () => {
  for (const causa of [null, undefined, false, 0, 'offline']) {
    const consulta = criarConsultaTarefas(async () => { throw causa; });
    await consulta.recarregar('/tarefas');
    assert.ok(consulta.estado.erro instanceof Error);
    assert.equal(consulta.estado.erro.cause, causa);
    assert.equal(consulta.estado.carregando, false);
    consulta.descartar();
  }
});

test('snapshot copia os indices sem executar map fornecido pela fonte', async () => {
  const tarefa = { id: 1, titulo: 'Original', concluida: false };
  const fonte = [tarefa];
  fonte.map = () => [{ ...tarefa, titulo: 'Substituida' }];
  const consulta = criarConsultaTarefas(async () => fonte);
  await consulta.recarregar('/tarefas');
  assert.deepEqual(consulta.estado.dados, [tarefa]);
  assert.ok(Object.isFrozen(consulta.estado.dados[0]));
});

test('diagnostica rejeicao de thenable com acesso unico a then', async (t) => {
  const erro = new Error('Falha do thenable');
  const erros = [];
  let leituras = 0;
  t.mock.method(console, 'error', (_mensagem, causa) => erros.push(causa));
  const consulta = criarConsultaTarefas();
  consulta.assinar(() => ({
    get then() {
      if (++leituras > 1) return undefined;
      return (_resolver, rejeitar) => rejeitar(erro);
    },
  }));
  await new Promise(setImmediate);
  assert.equal(leituras, 1);
  assert.deepEqual(erros, [erro]);
});
