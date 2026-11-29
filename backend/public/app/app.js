/* Entrada da PWA: bootstrap, rotas, render e ciclo de vida. */

import { ApiError, errorMessage, setUnauthorizedHandler } from './js/core/api.js';

import { $ } from './js/core/dom.js';
import { countdownText } from './js/core/format.js';

import { runtime } from './js/core/runtime.js';

import { currentRoute, resetAuthState, state } from './js/core/state.js';

import { toast } from './js/core/toast.js';

import { ensureRouteData, loadCore, loadNotifications, loadWallet, refreshSession } from './js/services/data.js';

import { handleChange, handleClick, handleSubmit } from './js/actions.js';

import { renderChrome, screenBootError, screenSplash } from './js/ui/chrome.js';

import { renderModal } from './js/ui/modal.js';

import { SCREENS } from './js/ui/screens.js';

function clearAuth() {
  resetAuthState();
  stopTimers();
}

function expireSession() {
  if (!state.token) return;
  clearAuth();
  navigate('login');
  toast('Sua sessão expirou. Entre novamente.', 'error');
}

function navigate(route) {
  if (state.modal) {
    state.modal = null;
    renderModal();
  }
  const hash = `#/${route}`;
  if (location.hash === hash) {
    render();
  } else {
    location.hash = hash;
  }
}

function render() {
  state.route = currentRoute();

  if (state.route !== 'login' && !state.token) state.route = 'login';
  if (state.route === 'login' && state.token && !state.bootError) state.route = 'home';

  renderChrome();
  const app = $('#app');

  if (state.bootError && state.route !== 'login') {
    app.innerHTML = screenBootError();
  } else if (state.loading && state.route !== 'login') {
    app.innerHTML = screenSplash();
  } else {
    app.innerHTML = (SCREENS[state.route] || SCREENS.home)();
  }

  renderModal();
  tick();
}

function startTimers() {
  stopTimers();
  state.clockId = setInterval(tick, 1000);
  state.pollId = setInterval(poll, 30000);
}

function stopTimers() {
  if (state.clockId) clearInterval(state.clockId);
  if (state.pollId) clearInterval(state.pollId);
  state.clockId = null;
  state.pollId = null;
}

function tick() {
  if (!state.session) return;
  const element = $('#session-countdown');
  if (!element) return;
  const text = countdownText(state.session.expira_em);
  element.textContent = text;

  if (text === '00:00:00' && state.expiryRefreshId !== state.session.id && state.online) {
    state.expiryRefreshId = state.session.id;
    refreshSession()
      .then(() => {
        state.expiryRefreshId = null;
        if (state.route === 'home' || state.route === 'sessao') render();
      })
      .catch(() => { state.expiryRefreshId = null; });
  }
}

async function poll() {
  if (!state.token || !state.online || document.hidden) return;

  try {
    await refreshSession();
    await loadNotifications();
    if (state.route === 'carteira') await loadWallet();

    const editing = ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName);
    if (!state.modal && !editing && ['home', 'sessao', 'carteira'].includes(state.route)) {
      render();
    } else {
      renderChrome();
    }
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) {
      // Uma falha de polling não deve interromper a tela atual.
      console.warn(errorMessage(error));
    }
  }
}

/* ---------------- routing / boot ---------------- */

async function onRouteChange() {
  state.route = currentRoute();

  if (state.route !== 'login' && !state.token) {
    navigate('login');
    return;
  }
  if (state.route === 'login' && state.token && !state.bootError) {
    navigate('home');
    return;
  }

  render();

  if (state.route !== 'login' && state.token && !state.bootError) {
    try {
      await ensureRouteData(state.route);
      render();
    } catch (error) {
      if (!(error instanceof ApiError && error.status === 401)) {
        toast(errorMessage(error), 'error');
      }
    }
  }
}

let bound = false;

function bindEvents() {
  if (bound) return;
  bound = true;

  window.addEventListener('hashchange', onRouteChange);
  document.addEventListener('click', handleClick);
  document.addEventListener('submit', handleSubmit);
  document.addEventListener('change', handleChange);
  document.addEventListener('click', (event) => {
    if (event.target.classList?.contains('modal-backdrop')) closeModal();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && state.modal) closeModal();
  });

  window.addEventListener('online', () => {
    state.online = true;
    renderChrome();
    toast('Conexão restabelecida.', 'success');
    if (state.token) poll();
  });
  window.addEventListener('offline', () => {
    state.online = false;
    renderChrome();
    toast('Você está offline.', 'error');
  });

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    state.deferredPrompt = event;
    if (state.route === 'perfil' || state.route === 'home') render();
  });
  window.addEventListener('appinstalled', () => {
    state.deferredPrompt = null;
    toast('App instalado no Android.', 'success');
    render();
  });

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && state.token) poll();
  });
}

function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) return;
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/app/sw.js', { scope: '/app/' }).catch(() => {
      // Em HTTP fora de localhost o navegador pode recusar o SW; o app continua funcionando.
    });
  });
}

async function boot() {
  registerServiceWorker();
  bindEvents();
  state.loading = true;
  state.bootError = '';
  render();

  if (!state.token) {
    state.loading = false;
    if (currentRoute() !== 'login') location.hash = '#/login';
    render();
    return;
  }

  try {
    await loadCore();
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      clearAuth();
      state.loading = false;
      navigate('login');
      return;
    }
    state.bootError = errorMessage(error);
    state.loading = false;
    render();
    return;
  }

  state.loading = false;
  const route = currentRoute();
  if (route === 'login') location.hash = '#/home';
  render();
  startTimers();

  try {
    await ensureRouteData(currentRoute());
    render();
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) {
      toast(errorMessage(error), 'error');
    }
  }
}

runtime.render = render;

runtime.navigate = navigate;

runtime.boot = boot;

runtime.clearAuth = clearAuth;

setUnauthorizedHandler(expireSession);

boot();
