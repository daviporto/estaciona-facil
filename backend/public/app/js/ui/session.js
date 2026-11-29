/* Tela de detalhe da sessão. */

import { durationLabel, esc, fullDate, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

import { sessionHero } from './components/session-hero.js';

function screenSessao() {
  const session = state.session;

  if (!session) {
    return `<section class="session-page">
      <div class="greeting">
        <span class="eyebrow">Sua sessão</span>
        <h1>Nenhum rotativo ativo.</h1>
        <p>Quando você estacionar, o acompanhamento e a renovação automática aparecem aqui.</p>
      </div>
      <div class="empty">
        <div class="empty-icon">${svg('car')}</div>
        <h3>Procurando uma vaga?</h3>
        <p>Veja as áreas rotativas próximas e ative em um toque.</p>
        <button class="btn btn-primary mt-8" type="button" data-action="nav" data-route="areas">Encontrar vaga</button>
      </div>
    </section>`;
  }

  const area = session.area || {};
  const auto = Boolean(session.renovacao_automatica);
  const events = state.sessionDetail?.eventos || [];

  return `<section class="session-page">
    <div class="greeting">
      <span class="eyebrow">Sua sessão</span>
      <h1>${esc(area.nome || 'Rotativo ativo')}</h1>
      <p>${esc(area.bairro || '')} · ${esc(session.placa_snapshot)}</p>
    </div>

    ${sessionHero(false)}

    <div class="card mt-12">
      <div class="switch-row">
        <div>
          <strong style="font-size:.86rem">Renovação automática</strong>
          <p class="hint">${auto ? 'O servidor renova um período antes de vencer.' : 'Ative para não precisar lembrar do próximo período.'}</p>
        </div>
        <label class="switch">
          <input type="checkbox" data-action="toggle-auto" ${auto ? 'checked' : ''} aria-label="Renovação automática">
          <span></span>
        </label>
      </div>
      <div class="detail-list">
        <div class="detail-row"><span>Vaga</span><strong>${esc(area.codigo || '—')} · ${Math.round((area.duracao_maxima_minutos || 0) / 60)}h máx.</strong></div>
        <div class="detail-row"><span>Início</span><strong>${fullDate(session.iniciada_em)}</strong></div>
        <div class="detail-row"><span>Vence</span><strong>${fullDate(session.expira_em)}</strong></div>
        <div class="detail-row"><span>Período pago</span><strong>${money(area.preco_periodo_centavos)} / ${durationLabel(area.minutos_por_periodo)}</strong></div>
        <div class="detail-row"><span>Total nesta sessão</span><strong>${money(session.valor_total_centavos)}</strong></div>
      </div>
      <div class="btn-row mt-16">
        <button class="btn btn-secondary" type="button" data-action="renew">${svg('refresh')} Renovar</button>
        <button class="btn btn-danger" type="button" data-action="end-session">${svg('x')} Encerrar</button>
      </div>
    </div>

    <div class="section-head"><h2>Histórico</h2></div>
    <div class="card">
      ${events.length
        ? `<div class="event-list">${events.slice(0, 8).map(eventRow).join('')}</div>`
        : '<p class="hint">Nenhum evento carregado ainda.</p>'}
    </div>

    <p class="hint mt-16" style="text-align:center">A renovação automática acontece no servidor, mesmo com o app fechado.</p>
  </section>`;
}

function eventRow(event) {
  const labels = {
    ativacao: 'Rotativo ativado',
    renovacao: 'Renovação automática',
    renovacao_falha: 'Falha na renovação',
    encerramento: 'Sessão encerrada',
    falha_encerramento: 'Falha ao encerrar',
    expiracao: 'Sessão expirada',
    aviso_expiracao: 'Aviso de expiração',
  };
  return `<div class="event-row">
    <span class="event-dot" style="background:${event.tipo === 'renovacao_falha' ? 'var(--orange)' : event.tipo === 'expiracao' ? 'var(--red)' : 'var(--primary)'}"></span>
    <div>
      <strong>${esc(labels[event.tipo] || event.tipo)}</strong>
      <span>${fullDate(event.created_at)}${event.mensagem ? ` · ${esc(event.mensagem)}` : ''}</span>
    </div>
  </div>`;
}

/* ---------------- wallet ---------------- */

export { screenSessao, eventRow };
