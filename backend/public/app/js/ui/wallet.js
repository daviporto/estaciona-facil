/* Tela da carteira. */

import { esc, fullDate, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

import { skeletonScreen } from './chrome.js';

function screenCarteira() {
  if (!state.user) return skeletonScreen();
  const saldo = state.wallet?.saldo_centavos ?? state.user?.carteira?.saldo_centavos ?? 0;
  const transacoes = state.wallet?.transacoes || [];

  return `<section>
    <div class="greeting">
      <span class="eyebrow">Carteira</span>
      <h1>Créditos para o rotativo.</h1>
      <p>Recargas simuladas para o MVP. Em produção, o Pix entraria aqui.</p>
    </div>

    <div class="wallet-hero">
      <span class="balance-label">Saldo disponível</span>
      <div class="balance-value">${money(saldo)}</div>
      <p class="wallet-note">Cada período de 60 min custa o valor da área escolhida.</p>
    </div>

    <div class="section-head"><h2>Adicionar créditos</h2></div>
    <div class="amount-grid">
      ${[1000, 2000, 5000, 10000].map((value) => `
        <button class="amount-btn" type="button" data-action="topup" data-value="${value}">${money(value)}</button>
      `).join('')}
    </div>
    <p class="hint mt-8">A recarga é imediata e simulada; nenhum pagamento real é processado.</p>

    <div class="section-head"><h2>Extrato recente</h2></div>
    <div class="card">
      ${transacoes.length
        ? `<div class="tx-list">${transacoes.map(transactionRow).join('')}</div>`
        : '<p class="hint">Nenhuma movimentação ainda. Adicione créditos para começar.</p>'}
    </div>
  </section>`;
}

function transactionRow(transaction) {
  const credit = transaction.tipo === 'recarga';
  return `<div class="tx-row">
    <div class="tx-icon ${credit ? '' : 'debit'}">${svg(credit ? 'plus' : 'car')}</div>
    <div class="tx-main">
      <strong>${esc(transaction.descricao || (credit ? 'Recarga' : 'Rotativo'))}</strong>
      <span>${fullDate(transaction.created_at)} · saldo ${money(transaction.saldo_apos_centavos)}</span>
    </div>
    <div class="tx-value ${credit ? 'credit' : 'debit'}">${credit ? '+' : ''}${money(transaction.valor_centavos)}</div>
  </div>`;
}

/* ---------------- notifications ---------------- */

export { screenCarteira, transactionRow };
