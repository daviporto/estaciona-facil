/* Chrome do app: topbar, bottom nav, splash e estados de boot. */

import { $, $$ } from '../core/dom.js';

import { esc } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

function renderChrome() {
  const logged = state.route !== 'login' && Boolean(state.token) && !state.bootError;
  $('#topbar').hidden = !logged;
  $('#bottom-nav').hidden = !logged;
  $('#offline-banner').hidden = state.online;

  const badge = $('#bell-badge');
  badge.hidden = state.unread <= 0;
  badge.textContent = state.unread > 9 ? '9+' : String(state.unread);

  $$('.nav-item').forEach((item) => {
    item.classList.toggle('active', item.dataset.route === state.route);
  });

  const dot = $('#nav-session-dot');
  if (dot) dot.hidden = !state.session;
}

function screenSplash() {
  return `<section class="splash">
    <span class="logo-mark logo-mark-lg" aria-hidden="true">P</span>
    <p>Carregando seu estacionamento…</p>
    <div class="spinner" aria-label="Carregando"></div>
  </section>`;
}

function screenBootError() {
  return `<section class="auth">
    <div class="auth-hero">
      <span class="logo-mark logo-mark-lg" aria-hidden="true">P</span>
      <h1>Não foi possível carregar.</h1>
      <p>${esc(state.bootError)}</p>
    </div>
    <div class="card">
      <div class="empty">
        <div class="empty-icon">${svg('info')}</div>
        <h3>Confira a conexão</h3>
        <p>O backend precisa estar rodando em <code>localhost:8000</code> e o celular precisa alcançá-lo.</p>
      </div>
      <div class="modal-actions">
        <button class="btn btn-primary btn-block" type="button" data-action="retry">Tentar novamente</button>
        <button class="btn btn-ghost btn-block" type="button" data-action="logout">Sair da conta</button>
      </div>
    </div>
  </section>`;
}

/* ---------------- auth ---------------- */

function skeletonScreen() {
  return `<section>
    <div class="skeleton skeleton-card" style="height:84px"></div>
    <div class="skeleton skeleton-card"></div>
    <div class="skeleton skeleton-card"></div>
  </section>`;
}


export { renderChrome, screenSplash, screenBootError, skeletonScreen };
