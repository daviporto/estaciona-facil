/* Tela inicial. */

import { esc, greeting, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

import { areaCard, emptyAreas } from './areas.js';

import { skeletonScreen } from './chrome.js';

import { sessionHero } from './components/session-hero.js';

import { notificationCard } from './notifications.js';

function screenHome() {
  if (!state.user) return skeletonScreen();

  return `<section class="greeting">
      <span class="eyebrow">${esc(greeting())}</span>
      <h1>${esc(state.user.name.split(' ')[0])}, seu carro está cuidado.</h1>
      <p>${state.session ? 'Renovação automática ativa enquanto você trabalha.' : 'Encontre uma vaga e deixe o resto com a gente.'}</p>
    </section>

    ${walletStrip()}
    ${sessionHero()}

    <div class="quick-grid">
      <button class="quick-card" type="button" data-action="nav" data-route="areas">
        <span class="quick-icon">${svg('map')}</span>
        <strong>Buscar vaga</strong>
        <span>Áreas 2h e 5h perto de você</span>
      </button>
      <button class="quick-card" type="button" data-action="nav" data-route="carteira">
        <span class="quick-icon">${svg('wallet')}</span>
        <strong>Créditos</strong>
        <span>Recarregue a carteira</span>
      </button>
      <button class="quick-card" type="button" data-action="nav" data-route="notificacoes">
        <span class="quick-icon">${svg('bell')}</span>
        <strong>Avisos</strong>
        <span>${state.unread ? `${state.unread} não lido${state.unread > 1 ? 's' : ''}` : 'Tudo em dia'}</span>
      </button>
      <button class="quick-card" type="button" data-action="nav" data-route="perfil">
        <span class="quick-icon">${svg('car')}</span>
        <strong>Veículos</strong>
        <span>${state.vehicles.length ? `${state.vehicles.length} cadastrado${state.vehicles.length > 1 ? 's' : ''}` : 'Cadastre seu carro'}</span>
      </button>
    </div>

    ${installBanner()}

    <div class="section-head">
      <h2>Perto de você</h2>
      <button class="text-btn" type="button" data-action="nav" data-route="areas">Ver todas</button>
    </div>
    ${state.areasLoading && !state.areas.length
      ? '<div class="skeleton skeleton-card"></div><div class="skeleton skeleton-card"></div>'
      : state.areas.slice(0, 2).map(areaCard).join('') || emptyAreas()}

    ${state.notifications.length ? `
      <div class="section-head">
        <h2>Últimos avisos</h2>
        <button class="text-btn" type="button" data-action="nav" data-route="notificacoes">Ver todos</button>
      </div>
      <div class="notif-list">${state.notifications.slice(0, 2).map(notificationCard).join('')}</div>
    ` : ''}

    <p class="hint mt-24" style="text-align:center">Dados de vagas e valores são simulados nesta versão do MVP.</p>
  </section>`;
}

function walletStrip() {
  const saldo = state.user?.carteira?.saldo_centavos ?? 0;
  return `<div class="balance-card">
    <div class="balance-top">
      <div>
        <span class="balance-label">Carteira</span>
        <div class="balance-value">${money(saldo)}</div>
      </div>
      <span class="live-pill" style="border-color:rgba(255,255,255,.2)">${svg('wallet')} Rotativo</span>
    </div>
    <div class="balance-actions">
      <button class="btn btn-secondary" type="button" data-action="nav" data-route="carteira">Adicionar créditos</button>
      <button class="btn btn-green" type="button" data-action="nav" data-route="areas">Estacionar agora</button>
    </div>
  </div>`;
}

function installBanner() {
  if (!state.deferredPrompt) return '';
  return `<div class="install-card mt-12">
    <div class="install-icon">${svg('download')}</div>
    <div>
      <strong>Instalar no Android</strong>
      <p>Abra como app e ganhe uma tela cheia, sem depender do navegador.</p>
    </div>
    <button class="btn btn-soft btn-sm" type="button" data-action="install">Instalar</button>
  </div>`;
}

export { screenHome, walletStrip, installBanner };
