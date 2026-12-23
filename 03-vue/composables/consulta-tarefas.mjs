import { aguardarComCancelamento } from '../consumo-api/aguardar-cancelamento.mjs';
import { buscarTarefas } from '../consumo-api/buscar-tarefas.mjs';
import { validarTarefas } from '../consumo-api/validar-tarefas.mjs';

function copiarContrato(tarefa) {
  if (tarefa === null || typeof tarefa !== 'object') throw new TypeError('Resposta de tarefas invalida.');
  const registro = {};
  for (const campo of ['id', 'titulo', 'concluida']) {
    const descritor = Object.getOwnPropertyDescriptor(tarefa, campo);
    if (!descritor?.enumerable || !Object.hasOwn(descritor, 'value')) {
      throw new TypeError('Resposta de tarefas invalida.');
    }
    registro[campo] = descritor.value;
  }
  return Object.freeze(registro);
}

export function criarConsultaTarefas(buscar = buscarTarefas) {
  if (typeof buscar !== 'function') throw new TypeError('Fonte de tarefas deve ser uma funcao.');
  let estado = Object.freeze({ dados: Object.freeze([]), erro: null, carregando: false });
  let versao = 0;
  let controlador;
  let descartada = false;
  const assinantes = new Set();

  function relatarErro(erro) {
    console.error('Erro em assinante de consulta:', erro);
  }

  function notificar(ouvinte, snapshot = estado) {
    try {
      const resultado = ouvinte(snapshot);
      if (resultado !== null && (typeof resultado === 'object' || typeof resultado === 'function')) {
        Promise.resolve(resultado).catch(relatarErro);
      }
    } catch (erro) {
      relatarErro(erro);
    }
  }

  function publicar(proximo) {
    estado = Object.freeze(proximo);
    const snapshot = estado;
    for (const ouvinte of [...assinantes]) {
      if (estado !== snapshot) break;
      if (assinantes.has(ouvinte)) notificar(ouvinte, snapshot);
    }
  }

  function cancelar() {
    const atual = ++versao;
    const anterior = controlador;
    controlador = undefined;
    anterior?.abort();
    if (atual === versao && estado.carregando) publicar({ ...estado, carregando: false });
  }

  async function recarregar(url) {
    if (descartada) throw new Error('Consulta ja descartada.');
    const atual = ++versao;
    const anterior = controlador;
    const controller = new AbortController();
    controlador = controller;
    anterior?.abort();
    if (atual !== versao || controller.signal.aborted) return;
    publicar({ ...estado, erro: null, carregando: true });
    if (atual !== versao || controller.signal.aborted) return;
    try {
      const dados = await aguardarComCancelamento(buscar(url, undefined, { signal: controller.signal }), controller.signal);
      if (atual === versao && !controller.signal.aborted) {
        validarTarefas(dados);
        const copias = Array.from({ length: dados.length }, (_, indice) => copiarContrato(dados[indice]));
        validarTarefas(copias);
        if (atual === versao && !controller.signal.aborted) {
          publicar({ ...estado, dados: Object.freeze(copias) });
        }
      }
    } catch (erro) {
      if (atual === versao && !controller.signal.aborted) {
        publicar({ ...estado, erro: erro instanceof Error ? erro : new Error('Falha ao consultar tarefas.', { cause: erro }) });
      }
    } finally {
      if (atual === versao) {
        controlador = undefined;
        publicar({ ...estado, carregando: false });
      }
    }
  }

  return {
    get estado() { return estado; },
    recarregar,
    cancelar,
    assinar(ouvinte) {
      if (descartada) throw new Error('Consulta ja descartada.');
      if (typeof ouvinte !== 'function') throw new TypeError('Assinante deve ser uma funcao.');
      const assinatura = snapshot => ouvinte(snapshot);
      assinantes.add(assinatura);
      notificar(assinatura);
      return () => assinantes.delete(assinatura);
    },
    descartar() {
      if (descartada) return;
      descartada = true;
      cancelar();
      assinantes.clear();
    },
  };
}
