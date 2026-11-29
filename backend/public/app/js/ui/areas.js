/* Mapa de áreas do rotativo. */

import { durationLabel, esc, money } from '../core/format.js';

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

function emptyAreas() {
  return `<div class="empty">
    <div class="empty-icon">${svg('map')}</div>
    <h3>Nenhuma área carregada</h3>
    <p>Toque em buscar para carregar as áreas do rotativo.</p>
    <button class="btn btn-secondary btn-sm" type="button" data-action="refresh">Carregar áreas</button>
  </div>`;
}

/* ---------------- areas ---------------- */

function screenAreas() {
  return `<section>
    <div class="greeting">
      <span class="eyebrow">Rotativo de BH</span>
      <h1>Onde você vai estacionar?</h1>
      <p>Vagas de 2h e 5h com ocupação simulada para esta demonstração.</p>
    </div>

    <div class="location-bar">
      <p>${state.areasNearby
        ? `Ordenado pela sua localização${state.nearbyLabel ? ` · ${esc(state.nearbyLabel)}` : ''}.`
        : 'Ative a localização para ver as vagas mais próximas primeiro.'}</p>
      <div class="row">
        <button class="btn btn-soft btn-sm" type="button" data-action="use-location">${svg('navigation')} Perto</button>
        ${state.areasNearby ? '<button class="btn btn-ghost btn-sm" type="button" data-action="all-areas">Todas</button>' : ''}
      </div>
    </div>

    ${state.areasLoading && !state.areas.length
      ? '<div class="skeleton skeleton-card"></div><div class="skeleton skeleton-card"></div><div class="skeleton skeleton-card"></div>'
      : state.areas.map(areaCard).join('') || emptyAreas()}

    <p class="hint mt-16" style="text-align:center">${state.areas.length} áreas disponíveis · ocupação <strong>mock</strong> atualizada a cada hora.</p>
  </section>`;
}

function areaCard(area) {
  const maxHours = Math.round(Number(area.duracao_maxima_minutos || 120) / 60);
  const ocupacao = Math.max(0, Math.min(100, Number(area.ocupacao_percentual) || 0));
  const livres = Number(area.vagas_livres) || 0;
  const full = livres <= 0;
  const barClass = ocupacao >= 90 ? 'full' : ocupacao >= 75 ? 'warn' : '';
  const distance = area.distancia_metros != null
    ? (area.distancia_metros >= 1000 ? `${(area.distancia_metros / 1000).toFixed(1)} km` : `${Math.round(area.distancia_metros)} m`)
    : '';

  return `<article class="card area-card">
    <div class="area-top">
      <div class="badges">
        <span class="badge badge-blue">${maxHours}h</span>
        <span class="badge ${full ? 'badge-orange' : 'badge-green'}">${full ? 'Lotado' : `${livres} livre${livres === 1 ? '' : 's'}`}</span>
        <span class="badge badge-mock">mock</span>
      </div>
      ${distance ? `<span class="distance">${distance}</span>` : ''}
    </div>
    <h3>${esc(area.nome)}</h3>
    <p class="area-sub">${esc(area.bairro)} · ${esc(area.logradouro)}</p>
    <div class="occupancy">
      <div class="occupancy-row">
        <strong>${ocupacao}% ocupado</strong>
        <span>${area.vagas_totais} vagas · ${area.abre_as}–${area.fecha_as}</span>
      </div>
      <div class="bar" aria-hidden="true"><span class="${barClass}" style="width:${ocupacao}%"></span></div>
    </div>
    <div class="area-foot">
      <div class="price">
        <strong>${money(area.preco_periodo_centavos)}</strong>
        <small>por ${durationLabel(area.minutos_por_periodo)} · até ${durationLabel(area.duracao_maxima_minutos)}</small>
      </div>
      <button class="btn ${full ? 'btn-secondary' : 'btn-primary'} btn-sm" type="button"
        ${full ? 'disabled' : ''} data-action="open-start" data-id="${area.id}">
        ${full ? 'Sem vagas' : 'Estacionar'}
      </button>
    </div>
  </article>`;
}

/* ---------------- session ---------------- */

export { screenAreas, areaCard, emptyAreas };
