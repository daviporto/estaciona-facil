/* Tela de perfil, veículos e instalação. */

import { dateOf, esc, initials, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { VERSION, state } from '../core/state.js';

import { skeletonScreen } from './chrome.js';

function screenPerfil() {
  if (!state.user) return skeletonScreen();
  const canInstall = Boolean(state.deferredPrompt);

  return `<section>
    <div class="greeting">
      <span class="eyebrow">Conta</span>
      <h1>Seu perfil.</h1>
      <p>Veículos, carteira e instalação do app.</p>
    </div>

    <div class="card profile-head">
      <span class="avatar">${esc(initials(state.user.name))}</span>
      <div>
        <h2>${esc(state.user.name)}</h2>
        <p>${esc(state.user.email)}</p>
        <p>${state.user.role === 'admin' ? 'Administrador' : 'Motorista'} · desde ${dateOf(state.user.created_at)}</p>
      </div>
    </div>

    <div class="card mt-12">
      <div class="spread">
        <div>
          <span class="balance-label" style="color:var(--muted)">Saldo</span>
          <div class="balance-value" style="color:var(--ink);font-size:1.4rem">${money(state.user.carteira?.saldo_centavos || 0)}</div>
        </div>
        <button class="btn btn-soft btn-sm" type="button" data-action="nav" data-route="carteira">Adicionar</button>
      </div>
    </div>

    <div class="section-head">
      <h2>Veículos</h2>
      <button class="text-btn" type="button" data-action="toggle-vehicle-form">${state.showVehicleForm ? 'Cancelar' : '+ Adicionar'}</button>
    </div>

    ${state.showVehicleForm ? vehicleForm() : ''}

    <div class="card">
      ${state.vehicles.length
        ? state.vehicles.map(vehicleRow).join('')
        : '<p class="hint">Nenhum veículo cadastrado. Adicione uma placa para ativar o rotativo.</p>'}
    </div>

    <div class="section-head"><h2>App</h2></div>
    <div class="card">
      ${canInstall ? `<div class="install-card" style="border:0;padding:0;background:transparent">
        <div class="install-icon">${svg('download')}</div>
        <div><strong>Instalar no Android</strong><p>Use em tela cheia como um app nativo.</p></div>
        <button class="btn btn-primary btn-sm" type="button" data-action="install">Instalar</button>
      </div>` : `<div class="install-card" style="border:0;padding:0;background:transparent">
        <div class="install-icon">${svg('info')}</div>
        <div><strong>Instalar no Android</strong><p>No Chrome, abra o menu ⋮ e toque em “Instalar app” ou “Adicionar à tela inicial”.</p></div>
      </div>`}
      <p class="hint mt-12">Versão ${VERSION} · PWA offline shell · backend em ${location.origin}</p>
    </div>

    <button class="btn btn-danger btn-block mt-16" type="button" data-action="logout">${svg('logout')} Sair da conta</button>
    <p class="hint mt-16" style="text-align:center">Estaciona Fácil · MVP para o rotativo de Belo Horizonte.</p>
  </section>`;
}

function vehicleForm() {
  return `<form class="card mt-8" data-form="add-vehicle" novalidate>
    <label class="field"><span>Placa</span><input class="input" name="placa" type="text" maxlength="8" placeholder="ABC1D23" autocapitalize="characters" required></label>
    <div class="row mt-8" style="align-items:stretch">
      <label class="field" style="flex:1"><span>Marca</span><input class="input" name="marca" type="text" placeholder="Fiat" required></label>
      <label class="field" style="flex:1"><span>Modelo</span><input class="input" name="modelo" type="text" placeholder="Argo" required></label>
    </div>
    <label class="field"><span>Cor <small class="muted">(opcional)</small></span><input class="input" name="cor" type="text" placeholder="Branco"></label>
    <button class="btn btn-primary btn-block mt-12" type="submit">Salvar veículo</button>
  </form>`;
}

function vehicleRow(vehicle) {
  return `<div class="vehicle-row">
    <span class="plate">${esc(vehicle.placa)}</span>
    <div class="vehicle-main">
      <strong>${esc(vehicle.marca)} ${esc(vehicle.modelo)}</strong>
      <span>${esc(vehicle.cor || 'Cor não informada')}${vehicle.ativo ? '' : ' · inativo'}</span>
    </div>
    <button class="icon-btn icon-btn-sm" type="button" data-action="delete-vehicle" data-id="${vehicle.id}" aria-label="Excluir ${esc(vehicle.placa)}">${svg('trash')}</button>
  </div>`;
}

/* ---------------- modal ---------------- */

export { screenPerfil, vehicleForm, vehicleRow };
