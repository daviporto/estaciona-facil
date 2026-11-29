/* Herói da sessão usado na home e na tela de sessão. */

import { countdownText, esc, timeOf } from '../../core/format.js';

import { state } from '../../core/state.js';

function sessionHero(showActions = true) {
  const session = state.session;

  if (!session) {
    return `<div class="session-hero is-empty mt-12">
      <div class="session-hero-top">
        <span class="badge badge-blue">Pronto para começar</span>
      </div>
      <h2>Nenhuma sessão ativa</h2>
      <p>Encontre uma vaga rotativa e ative em segundos.</p>
      <div class="session-actions">
        <button class="btn btn-primary" type="button" data-action="nav" data-route="areas">Encontrar vaga</button>
      </div>
    </div>`;
  }

  const area = session.area || {};
  const auto = Boolean(session.renovacao_automatica);

  return `<div class="session-hero mt-12">
    <div class="session-hero-top">
      <span class="live-pill"><i></i> Em andamento</span>
      <span class="badge ${auto ? 'badge-green' : 'badge-orange'}">${auto ? 'Auto' : 'Manual'}</span>
    </div>
    <h2>${esc(area.nome || 'Rotativo ativo')}</h2>
    <p>${esc(session.placa_snapshot)} · ${esc(area.bairro || '')} ${area.codigo ? `· ${esc(area.codigo)}` : ''}</p>
    <div class="countdown" id="session-countdown">${countdownText(session.expira_em)}</div>
    <div class="countdown-label">tempo restante · vence às ${timeOf(session.expira_em)}</div>
    <div class="session-meta">
      <div class="meta-box"><span>Início</span><strong>${timeOf(session.iniciada_em)}</strong></div>
      <div class="meta-box"><span>Renovações</span><strong>${session.renovacoes || 0}</strong></div>
    </div>
    ${showActions ? `<div class="session-actions">
      <button class="btn btn-secondary" type="button" data-action="nav" data-route="sessao">Detalhes</button>
      <button class="btn btn-secondary" type="button" data-action="renew">Renovar</button>
    </div>` : ''}
  </div>`;
}

export { sessionHero };
