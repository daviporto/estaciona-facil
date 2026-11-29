/* Bottom sheet de ativação do rotativo. */

import { $ } from '../core/dom.js';

import { durationLabel, esc, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { runtime } from '../core/runtime.js';

import { state } from '../core/state.js';

import { toast } from '../core/toast.js';

const navigate = (route) => runtime.navigate(route);

function openStart(areaId) {
  const area = state.areas.find((item) => Number(item.id) === Number(areaId));
  if (!area) return;

  const activeVehicles = state.vehicles.filter((vehicle) => vehicle.ativo);
  if (!activeVehicles.length) {
    toast('Cadastre um veículo ativo antes de estacionar.', 'error');
    navigate('perfil');
    return;
  }

  state.modal = {
    type: 'start',
    area,
    veiculoId: activeVehicles[0].id,
    minutos: Number(area.minutos_por_periodo) || 60,
    automatica: true,
    error: '',
    submitting: false,
  };
  renderModal();
}

function renderModal() {
  const root = $('#modal-root');
  document.body.style.overflow = state.modal ? 'hidden' : '';

  if (!state.modal || state.modal.type !== 'start') {
    root.innerHTML = '';
    return;
  }

  const modal = state.modal;
  const area = modal.area;
  const activeVehicles = state.vehicles.filter((vehicle) => vehicle.ativo);
  const period = Number(area.minutos_por_periodo) || 60;
  const max = Number(area.duracao_maxima_minutos) || 120;
  const durations = [];
  for (let minutes = period; minutes <= max; minutes += period) durations.push(minutes);
  const selectedMinutes = durations.includes(Number(modal.minutos)) ? Number(modal.minutos) : period;
  const price = Math.round((selectedMinutes / period) * Number(area.preco_periodo_centavos || 0));

  root.innerHTML = `<div class="modal-backdrop">
    <div class="modal-sheet" role="dialog" aria-modal="true" aria-labelledby="start-title">
      <div class="modal-handle"></div>
      <div class="modal-head">
        <div>
          <h2 id="start-title">Estacionar em ${esc(area.nome)}</h2>
          <p>${esc(area.bairro)} · até ${durationLabel(max)} · ${esc(area.abre_as)}–${esc(area.fecha_as)}</p>
        </div>
        <button class="modal-close" type="button" data-action="close-modal" aria-label="Fechar">${svg('x')}</button>
      </div>

      ${activeVehicles.length ? `<form data-form="start-session" novalidate>
        <label class="field">
          <span>Veículo</span>
          <select class="select" name="veiculo_id" required>
            ${activeVehicles.map((vehicle) => `<option value="${vehicle.id}" ${Number(vehicle.id) === Number(modal.veiculoId) ? 'selected' : ''}>${esc(vehicle.placa)} · ${esc(vehicle.marca)} ${esc(vehicle.modelo)}</option>`).join('')}
          </select>
        </label>

        <div class="field">
          <span>Quanto tempo agora?</span>
          <div class="option-list">
            ${durations.map((minutes) => `
              <label class="option">
                <input type="radio" name="minutos" value="${minutes}" ${minutes === selectedMinutes ? 'checked' : ''}>
                <span><strong>${durationLabel(minutes)}</strong><span>${minutes / period} período${minutes / period > 1 ? 's' : ''} de ${durationLabel(period)}</span></span>
                <span class="option-price">${money((minutes / period) * Number(area.preco_periodo_centavos || 0))}</span>
              </label>
            `).join('')}
          </div>
        </div>

        <div class="switch-row">
          <div>
            <strong style="font-size:.84rem">Renovar automaticamente</strong>
            <p class="hint">Renova um período por vez até o limite da área.</p>
          </div>
          <label class="switch">
            <input type="checkbox" name="automatica" ${modal.automatica ? 'checked' : ''}>
            <span></span>
          </label>
        </div>

        <div class="modal-summary">
          <div class="detail-row"><span>Vaga</span><strong>${esc(area.codigo)}</strong></div>
          <div class="detail-row"><span>Preço agora</span><strong id="start-price">${money(price)}</strong></div>
          <div class="detail-row"><span>Saldo</span><strong>${money(state.user?.carteira?.saldo_centavos || 0)}</strong></div>
        </div>

        ${modal.error ? `<div class="form-error">${esc(modal.error)}</div>` : ''}

        <div class="modal-actions">
          <button class="btn btn-primary btn-lg btn-block" type="submit" ${modal.submitting ? 'disabled' : ''}>${modal.submitting ? 'Ativando…' : `Ativar rotativo · ${money(price)}`}</button>
          <p class="hint" style="text-align:center">A ocupação é simulada. A ativação real será integrada depois.</p>
        </div>
      </form>` : `<div class="empty"><p class="hint">Nenhum veículo ativo.</p></div>`}
    </div>
  </div>`;
}

function closeModal() {
  state.modal = null;
  renderModal();
}

/* ---------------- data ---------------- */

export { openStart, renderModal, closeModal };
