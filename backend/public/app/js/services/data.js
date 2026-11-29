/* Carregamento de dados da API e garantia de dados por rota. */

import { api } from '../core/api.js';

import { state } from '../core/state.js';

async function loadCore() {
  const [me, vehicles, atual, notifications] = await Promise.all([
    api('/auth/me'),
    api('/veiculos'),
    api('/sessoes/atual'),
    api('/notificacoes?per_page=20'),
  ]);

  state.user = me;
  state.vehicles = vehicles || [];
  state.session = atual?.sessao || null;
  state.notifications = notifications?.data || [];
  state.unread = notifications?.nao_lidas || 0;
}

async function loadAreas(lat = null, lng = null) {
  state.areasLoading = true;
  const params = new URLSearchParams();
  if (lat != null && lng != null) {
    params.set('lat', String(lat));
    params.set('lng', String(lng));
    params.set('raio_metros', '3000');
  }
  const query = params.toString();
  try {
    state.areas = await api(`/areas${query ? `?${query}` : ''}`, { auth: false });
    state.areasNearby = Boolean(lat != null && lng != null);
    state.nearbyLabel = state.areasNearby ? 'raio de 3 km' : '';
  } finally {
    state.areasLoading = false;
  }
}

async function loadWallet() {
  state.walletLoading = true;
  try {
    state.wallet = await api('/carteira');
  } finally {
    state.walletLoading = false;
  }
}

async function loadNotifications() {
  state.notificationsLoading = true;
  try {
    const data = await api('/notificacoes?per_page=50');
    state.notifications = data?.data || [];
    state.unread = data?.nao_lidas || 0;
  } finally {
    state.notificationsLoading = false;
  }
}

async function refreshSession() {
  const atual = await api('/sessoes/atual');
  if (atual?.sessao?.id !== state.session?.id) state.sessionDetail = null;
  state.session = atual?.sessao || null;
}

async function loadSessionDetail() {
  if (!state.session) {
    state.sessionDetail = null;
    return;
  }
  if (state.sessionDetail?.id === state.session.id) return;
  state.sessionDetail = await api(`/sessoes/${state.session.id}`);
}

async function ensureRouteData(route) {
  if (route === 'home') {
    if (!state.user) await loadCore();
    if (!state.areas.length) await loadAreas();
  } else if (route === 'areas') {
    if (!state.areas.length) await loadAreas();
  } else if (route === 'carteira') {
    if (!state.wallet) await loadWallet();
  } else if (route === 'sessao') {
    await refreshSession();
    await loadSessionDetail();
  } else if (route === 'notificacoes') {
    await loadNotifications();
  } else if (route === 'perfil') {
    if (!state.user) await loadCore();
  }
}

/* ---------------- actions ---------------- */

export { loadCore, loadAreas, loadWallet, loadNotifications, refreshSession, loadSessionDetail, ensureRouteData };
