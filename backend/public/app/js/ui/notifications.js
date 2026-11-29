/* Tela de notificações. */

import { esc, relative } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

function screenNotificacoes() {
  return `<section>
    <div class="greeting">
      <span class="eyebrow">Avisos</span>
      <h1>Notificações.</h1>
      <p>Renovações, prazos e falhas do seu rotativo em um só lugar.</p>
    </div>

    ${state.notifications.length ? `
      <div class="spread" style="margin-bottom:10px">
        <span class="hint">${state.unread ? `${state.unread} não lida${state.unread > 1 ? 's' : ''}` : 'Tudo lido'}</span>
        <button class="text-btn" type="button" data-action="mark-all">Marcar todas como lidas</button>
      </div>
      <div class="notif-list">${state.notifications.map(notificationCard).join('')}</div>
    ` : `<div class="empty">
      <div class="empty-icon">${svg('bell')}</div>
      <h3>Nenhuma notificação</h3>
      <p>Quando o rotativo for renovado ou estiver perto de vencer, você verá o aviso aqui.</p>
    </div>`}
  </section>`;
}

function notificationCard(notification) {
  const unread = !notification.lida_em;
  const good = notification.tipo === 'renovacao_sucesso';
  const warn = notification.tipo?.includes('falha') || notification.tipo === 'sessao_expirada';
  const iconName = good ? 'check' : warn ? 'alert' : notification.tipo === 'sessao_a_expirar' ? 'clock' : 'info';

  return `<article class="notif-card ${unread ? 'unread' : ''}">
    <div class="notif-icon ${good ? 'good' : warn ? 'warn' : ''}">${svg(iconName)}</div>
    <div class="notif-body">
      <strong>${esc(notification.titulo)}</strong>
      <p>${esc(notification.mensagem)}</p>
      <time>${relative(notification.created_at)}</time>
    </div>
    ${unread ? `<button class="notif-mark" type="button" data-action="mark-one" data-id="${notification.id}" aria-label="Marcar como lida">${svg('check')}</button>` : ''}
  </article>`;
}

/* ---------------- profile ---------------- */

export { screenNotificacoes, notificationCard };
