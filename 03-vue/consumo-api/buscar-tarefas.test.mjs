import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buscarTarefas, ErroHttp } from './buscar-tarefas.mjs';

test('encaminha URL e Accept e aceita lista valida ou vazia', async () => {
  for (const tarefas of [[], [{ id: 1, titulo: 'Estudar', concluida: false }]]) {
    const resultado = await buscarTarefas('/tarefas', async (url, options) => {
      assert.equal(url, '/tarefas');
      assert.equal(options.headers.Accept, 'application/json');
      return { ok: true, json: async () => tarefas };
    });
    assert.deepEqual(resultado, tarefas);
  }
});

test('rejeita HTTP sem tentar interpretar corpo de erro', async () => {
  await assert.rejects(buscarTarefas('/tarefas', async () => ({ ok: false, status: 503 })), /503/);
});

test('expoe status HTTP sem exigir interpretar texto de erro', async () => {
  for (const status of [401, 403, 404, 429, 503]) {
    await assert.rejects(buscarTarefas('/tarefas', async () => ({ ok: false, status })), (erro) => {
      assert.ok(erro instanceof ErroHttp);
      assert.equal(erro.name, 'ErroHttp');
      assert.equal(erro.status, status);
      return true;
    });
  }
});

test('propaga falha de rede e JSON malformado', async () => {
  await assert.rejects(buscarTarefas('/tarefas', async () => { throw new Error('offline'); }), /offline/);
  await assert.rejects(buscarTarefas('/tarefas', async () => ({
    ok: true, json: async () => { throw new SyntaxError('JSON'); },
  })), SyntaxError);
});

test('rejeita formato inesperado e itens invalidos', async () => {
  for (const dados of [{}, null, [null], [{}], [{ id: 1, titulo: ' ', concluida: false }]]) {
    await assert.rejects(buscarTarefas('/tarefas', async () => ({
      ok: true, json: async () => dados,
    })), TypeError);
  }
});

test('rejeita identificadores repetidos para evitar chaves ambiguas na interface', async () => {
  const tarefas = [
    { id: 1, titulo: 'Primeira', concluida: false },
    { id: 1, titulo: 'Outra', concluida: true },
  ];
  await assert.rejects(buscarTarefas('/tarefas', async () => ({
    ok: true, json: async () => tarefas,
  })), /duplicados/);
});

test('encaminha cancelamento e preserva a identidade da falha', async () => {
  const controller = new AbortController();
  controller.abort();
  const motivo = controller.signal.reason;
  await assert.rejects(buscarTarefas('/tarefas', async (_url, { signal }) => {
    assert.equal(signal, controller.signal);
    signal.throwIfAborted();
  }, { signal: controller.signal }), (erro) => erro === motivo);
});

test('nao inicia requisicao com sinal previamente cancelado', async () => {
  const controller = new AbortController();
  controller.abort(new Error('cancelado antes'));
  let chamadas = 0;
  await assert.rejects(buscarTarefas('/tarefas', async () => {
    chamadas += 1;
  }, { signal: controller.signal }), (erro) => erro === controller.signal.reason);
  assert.equal(chamadas, 0);
});

test('descarta resultado cancelado durante leitura do JSON', async () => {
  const controller = new AbortController();
  await assert.rejects(buscarTarefas('/tarefas', async () => ({
    ok: true,
    json: async () => {
      controller.abort(new Error('consulta substituida'));
      return [];
    },
  }), { signal: controller.signal }), (erro) => erro === controller.signal.reason);
});

test('integra com Response real e consome JSON uma unica vez sem rede', async () => {
  const tarefas = [{ id: 1, titulo: 'Estudar', concluida: false }];
  const resposta = new Response(JSON.stringify(tarefas), { headers: { 'Content-Type': 'application/json' } });
  assert.deepEqual(await buscarTarefas('/tarefas', async () => resposta), tarefas);
  assert.equal(resposta.bodyUsed, true);
});

test('Response de erro preserva corpo e JSON malformado falha na leitura real', async () => {
  const indisponivel = new Response('<html>erro</html>', { status: 503 });
  await assert.rejects(buscarTarefas('/tarefas', async () => indisponivel), ErroHttp);
  assert.equal(indisponivel.bodyUsed, false);
  await assert.rejects(buscarTarefas('/tarefas', async () => new Response('{')), SyntaxError);
});

test('cancelamento sem timeout encerra fonte pendente que ignora signal', async () => {
  const controller = new AbortController();
  const consulta = buscarTarefas('/', () => new Promise(() => {}), { signal: controller.signal });
  const motivo = new Error('Sair da tela');
  controller.abort(motivo);
  await assert.rejects(consulta, erro => erro === motivo);
});

test('rejeita resposta com ok nao booleano antes de ler o corpo', async () => {
  for (const ok of ['false', 1, {}, undefined]) {
    let leituras = 0;
    await assert.rejects(buscarTarefas('/', async () => ({ ok, json() { leituras += 1; return []; } })), TypeError);
    assert.equal(leituras, 0);
  }
});

test('status HTTP precisa ser numerico e valido mesmo em fontes injetadas', async () => {
  for (const status of [undefined, null, '503', NaN, Infinity, 99, 600, 404.5, -1]) {
    let leituras = 0;
    await assert.rejects(buscarTarefas('/', async () => ({
      ok: false, status, json() { leituras += 1; return []; },
    })), TypeError);
    assert.equal(leituras, 0);
  }
  const erroDeRede = Response.error();
  await assert.rejects(buscarTarefas('/', async () => erroDeRede), erro => erro instanceof ErroHttp && erro.status === 0);
});

test('cancelamento ao ler o indicador HTTP impede a leitura do corpo', async () => {
  const controlador = new AbortController();
  const resposta = {
    get ok() { controlador.abort(); return true; },
    json() { assert.fail('Corpo lido apos cancelamento'); },
  };
  await assert.rejects(
    buscarTarefas('/tarefas', async () => resposta, { signal: controlador.signal }),
    { name: 'AbortError' },
  );
});

test('usa o mesmo indicador HTTP na validacao e na decisao de ler o corpo', async () => {
  let leituras = 0;
  const resposta = {
    get ok() { return ++leituras !== 1; },
    status: 503,
    json() { assert.fail('Corpo de resposta com falha'); },
  };
  await assert.rejects(buscarTarefas('/tarefas', async () => resposta), { name: 'ErroHttp', status: 503 });
  assert.equal(leituras, 1);
});

test('cancelamento durante a leitura de ok ou status prevalece sobre erro HTTP', async () => {
  for (const campo of ['ok', 'status']) {
    const controlador = new AbortController();
    const resposta = {
      get ok() {
        if (campo === 'ok') controlador.abort();
        return false;
      },
      get status() {
        assert.equal(campo, 'status');
        controlador.abort();
        return 503;
      },
    };
    await assert.rejects(buscarTarefas('/', async () => resposta, { signal: controlador.signal }),
      { name: 'AbortError' });
  }
});
