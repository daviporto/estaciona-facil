/* Cliente HTTP e tradução de erros da API. */

import { state } from './state.js';

export const API_BASE = '/api';

let unauthorizedHandler = () => {};

export function setUnauthorizedHandler(handler) { unauthorizedHandler = handler; }

export class ApiError extends Error {
  constructor(status, data) {
    super(data?.message || 'Falha na requisição');
    this.name = 'ApiError';
    this.status = status;
    this.data = data || {};
  }
}

export const ERROR_CODES = {
  SALDO_INSUFICIENTE: 'Saldo insuficiente. Adicione créditos na carteira.',
  SESSAO_ATIVA_EXISTENTE: 'Este veículo já tem uma sessão ativa.',
  FORA_DO_HORARIO: 'Fora do horário de funcionamento desta área.',
  LIMITE_PERMANENCIA: 'O limite de permanência desta área foi atingido.',
  AREA_INATIVA: 'Esta área está desativada no momento.',
  SESSAO_NAO_ATIVA: 'Esta sessão não está mais ativa.',
  VEICULO_INATIVO: 'Este veículo está inativo.',
  VEICULO_COM_SESSOES: 'Este veículo tem sessões registradas e não pode ser excluído.',
  AREA_COM_SESSOES: 'Esta área tem sessões registradas e não pode ser excluída.',
  ROTATIVO_INDISPONIVEL: 'O rotativo está indisponível. Tente novamente em instantes.',
};

function errorMessage(error) {
  if (error instanceof ApiError) {
    if (error.status === 0) return 'Sem conexão com o servidor. Verifique sua internet.';
    if (error.data?.errors) {
      const first = Object.values(error.data.errors)[0];
      if (Array.isArray(first) && first[0]) return first[0];
    }
    if (error.data?.codigo && ERROR_CODES[error.data.codigo]) {
      return ERROR_CODES[error.data.codigo];
    }
    return error.data?.message || 'Não foi possível concluir a ação.';
  }
  return error?.message || 'Não foi possível concluir a ação.';
}

async function api(path, { method = 'GET', body = null, auth = true } = {}) {
  const headers = { Accept: 'application/json' };
  if (body !== null) headers['Content-Type'] = 'application/json';
  if (auth && state.token) headers.Authorization = `Bearer ${state.token}`;

  let response;
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      headers,
      body: body === null ? undefined : JSON.stringify(body),
      cache: 'no-store',
    });
  } catch (error) {
    throw new ApiError(0, { message: 'Sem conexão com o servidor.' });
  }

  const text = await response.text();
  let data = null;
  if (text) {
    try { data = JSON.parse(text); } catch { data = { message: text }; }
  }

  if (!response.ok) {
    if (response.status === 401 && auth) unauthorizedHandler();
    throw new ApiError(response.status, data);
  }

  return data;
}

export { errorMessage, api };
