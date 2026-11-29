/* Handlers de eventos e ações do usuário. */

import { api, ApiError, errorMessage } from './core/api.js';

import { $ } from './core/dom.js';

import { money } from './core/format.js';

import { runtime } from './core/runtime.js';

import { setToken, state } from './core/state.js';

import { toast } from './core/toast.js';

import { loadAreas, loadCore, loadNotifications, loadSessionDetail, loadWallet, refreshSession } from './services/data.js';

import { showFormError } from './ui/forms.js';

import { closeModal, openStart, renderModal } from './ui/modal.js';

const navigate = (route) => runtime.navigate(route);

const boot = () => runtime.boot();

const render = () => runtime.render();

const clearAuth = () => runtime.clearAuth();

async function handleClick(event) {
  const target = event.target.closest('[data-action]');
  if (!target) return;

  const action = target.dataset.action;

  try {
    if (action === 'nav') {
      navigate(target.dataset.route);
      return;
    }

    if (action === 'auth-mode') {
      state.authMode = target.dataset.mode === 'register' ? 'register' : 'login';
      render();
      return;
    }

    if (action === 'demo-login') {
      state.authMode = 'login';
      render();
      const form = $('form[data-form="login"]');
      if (!form) return;
      form.elements.email.value = 'motorista@estacionafacil.test';
      form.elements.password.value = 'password';
      form.requestSubmit();
      return;
    }

    if (action === 'retry') {
      await boot();
      return;
    }

    if (action === 'logout') {
      await logout();
      return;
    }

    if (action === 'refresh') {
      await refreshCurrentRoute();
      return;
    }

    if (action === 'use-location') {
      await useLocation();
      return;
    }

    if (action === 'all-areas') {
      await loadAreas();
      render();
      return;
    }

    if (action === 'open-start') {
      openStart(Number(target.dataset.id));
      return;
    }

    if (action === 'close-modal') {
      closeModal();
      return;
    }

    if (action === 'topup') {
      await topUp(Number(target.dataset.value), target);
      return;
    }

    if (action === 'mark-one') {
      await markNotificationRead(Number(target.dataset.id));
      return;
    }

    if (action === 'mark-all') {
      await markAllNotificationsRead();
      return;
    }

    if (action === 'renew') {
      await renewSession(target);
      return;
    }

    if (action === 'end-session') {
      await endSession(target);
      return;
    }

    if (action === 'toggle-vehicle-form') {
      state.showVehicleForm = !state.showVehicleForm;
      render();
      return;
    }

    if (action === 'delete-vehicle') {
      await deleteVehicle(Number(target.dataset.id));
      return;
    }

    if (action === 'install') {
      await installApp();
    }
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) {
      toast(errorMessage(error), 'error');
    }
  }
}

async function handleSubmit(event) {
  const form = event.target.closest('form[data-form]');
  if (!form) return;
  event.preventDefault();

  const type = form.dataset.form;
  const submit = form.querySelector('button[type="submit"]');
  const original = submit?.innerHTML;
  if (submit) {
    submit.disabled = true;
    submit.textContent = 'Aguarde…';
  }

  try {
    if (type === 'login') {
      const data = await api('/auth/login', {
        auth: false,
        method: 'POST',
        body: {
          email: form.elements.email.value.trim(),
          password: form.elements.password.value,
        },
      });
      setToken(data.token);
      state.user = data.user;
      state.bootError = '';
      await loadCore();
      state.loading = false;
      navigate('home');
      toast(`Bem-vindo, ${firstName(state.user.name)}!`, 'success');
      return;
    }

    if (type === 'register') {
      const data = await api('/auth/register', {
        auth: false,
        method: 'POST',
        body: {
          name: form.elements.name.value.trim(),
          email: form.elements.email.value.trim(),
          telefone: form.elements.telefone.value.trim() || null,
          password: form.elements.password.value,
          password_confirmation: form.elements.password_confirmation.value,
        },
      });
      setToken(data.token);
      state.user = data.user;
      state.bootError = '';
      await loadCore();
      state.loading = false;
      navigate('home');
      toast('Conta criada. Bem-vindo ao Estaciona Fácil!', 'success');
      return;
    }

    if (type === 'add-vehicle') {
      const vehicle = await api('/veiculos', {
        method: 'POST',
        body: {
          placa: form.elements.placa.value.trim(),
          marca: form.elements.marca.value.trim(),
          modelo: form.elements.modelo.value.trim(),
          cor: form.elements.cor.value.trim() || null,
        },
      });
      state.vehicles.push(vehicle);
      state.showVehicleForm = false;
      render();
      toast('Veículo cadastrado.', 'success');
      return;
    }

    if (type === 'start-session') {
      const modal = state.modal;
      if (!modal) return;
      const data = new FormData(form);
      modal.veiculoId = Number(data.get('veiculo_id'));
      modal.minutos = Number(data.get('minutos'));
      modal.automatica = data.get('automatica') === 'on';
      modal.error = '';
      modal.submitting = true;
      renderModal();

      try {
        await api('/sessoes', {
          method: 'POST',
          body: {
            veiculo_id: modal.veiculoId,
            area_id: modal.area.id,
            minutos: modal.minutos,
            renovacao_automatica: modal.automatica,
          },
        });
        closeModal();
        await loadCore();
        await loadWallet();
        navigate('sessao');
        toast('Rotativo ativado. A renovação automática está cuidando do tempo.', 'success');
      } catch (error) {
        modal.error = errorMessage(error);
        modal.submitting = false;
        renderModal();
      }
      return;
    }
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) {
      showFormError(form, errorMessage(error));
    }
  } finally {
    if (submit && submit.isConnected) {
      submit.disabled = false;
      submit.innerHTML = original;
    }
  }
}

function handleChange(event) {
  const target = event.target;

  if (target.matches('[data-action="toggle-auto"]')) {
    toggleAutoRenewal(target.checked, target);
    return;
  }

  if (target.name === 'minutos' && state.modal) {
    const minutes = Number(target.value);
    state.modal.minutos = minutes;
    const area = state.modal.area;
    const price = Math.round((minutes / area.minutos_por_periodo) * area.preco_periodo_centavos);
    const priceElement = $('#start-price');
    if (priceElement) priceElement.textContent = money(price);
    const submit = $('form[data-form="start-session"] button[type="submit"]');
    if (submit) submit.textContent = `Ativar rotativo · ${money(price)}`;
    return;
  }

  if (target.name === 'automatica' && state.modal) {
    state.modal.automatica = target.checked;
  }
}

async function refreshCurrentRoute() {
  if (state.route === 'home') {
    await loadCore();
    await loadAreas();
    await loadWallet();
  } else if (state.route === 'areas') {
    await loadAreas();
  } else if (state.route === 'carteira') {
    await loadWallet();
  } else if (state.route === 'sessao') {
    await refreshSession();
    await loadSessionDetail();
    await loadWallet();
  } else if (state.route === 'notificacoes') {
    await loadNotifications();
  } else if (state.route === 'perfil') {
    await loadCore();
  }
  render();
}

async function useLocation() {
  if (!navigator.geolocation) {
    toast('Seu navegador não oferece localização.', 'error');
    await loadAreas();
    render();
    return;
  }

  toast('Buscando sua localização…');
  navigator.geolocation.getCurrentPosition(
    async (position) => {
      try {
        await loadAreas(position.coords.latitude, position.coords.longitude);
        render();
        toast('Áreas ordenadas pela sua localização.', 'success');
      } catch (error) {
        toast(errorMessage(error), 'error');
      }
    },
    async (error) => {
      const message = error.code === 1
        ? 'Permissão de localização negada. Mostrando todas as áreas.'
        : 'Não foi possível obter a localização. Mostrando todas as áreas.';
      toast(message, 'error');
      try {
        await loadAreas();
        render();
      } catch (loadError) {
        toast(errorMessage(loadError), 'error');
      }
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
  );
}

async function topUp(value, button) {
  if (button) {
    button.disabled = true;
    button.textContent = '…';
  }

  try {
    const result = await api('/carteira/recargas', {
      method: 'POST',
      body: {
        valor_centavos: value,
        metodo: 'pix',
        chave_idempotencia: `pwa-${state.user.id}-${Date.now()}`,
      },
    });
    if (state.user) state.user.carteira = result.carteira;
    await loadWallet();
    render();
    toast(`Recarga de ${money(value)} confirmada.`, 'success');
  } finally {
    if (button?.isConnected) {
      button.disabled = false;
      button.textContent = money(value);
    }
  }
}

async function renewSession(button) {
  if (!state.session) return;
  if (button) button.disabled = true;
  try {
    const session = await api(`/sessoes/${state.session.id}/renovar`, { method: 'POST' });
    state.session = session;
    state.sessionDetail = null;
    await loadWallet();
    await loadCore();
    render();
    toast('Período renovado.', 'success');
  } finally {
    if (button?.isConnected) button.disabled = false;
  }
}

async function endSession(button) {
  if (!state.session) return;
  if (!window.confirm('Encerrar a sessão agora? Os períodos já pagos não são estornados.')) return;
  if (button) button.disabled = true;
  try {
    await api(`/sessoes/${state.session.id}/encerrar`, { method: 'POST' });
    state.session = null;
    state.sessionDetail = null;
    await loadCore();
    await loadWallet();
    navigate('home');
    toast('Sessão encerrada.', 'success');
  } finally {
    if (button?.isConnected) button.disabled = false;
  }
}

async function toggleAutoRenewal(checked, input) {
  if (!state.session) return;
  input.disabled = true;
  try {
    const session = await api(`/sessoes/${state.session.id}`, {
      method: 'PATCH',
      body: { renovacao_automatica: checked },
    });
    state.session = session;
    render();
    toast(checked ? 'Renovação automática ativada.' : 'Renovação automática desligada.', checked ? 'success' : 'info');
  } catch (error) {
    input.checked = !checked;
    toast(errorMessage(error), 'error');
  } finally {
    if (input.isConnected) input.disabled = false;
  }
}

async function markNotificationRead(id) {
  await api(`/notificacoes/${id}/lida`, { method: 'PATCH' });
  const item = state.notifications.find((notification) => Number(notification.id) === Number(id));
  if (item && !item.lida_em) {
    item.lida_em = new Date().toISOString();
    state.unread = Math.max(0, state.unread - 1);
  }
  render();
}

async function markAllNotificationsRead() {
  await api('/notificacoes/ler-todas', { method: 'POST' });
  const now = new Date().toISOString();
  state.notifications.forEach((notification) => { notification.lida_em = notification.lida_em || now; });
  state.unread = 0;
  render();
  toast('Notificações marcadas como lidas.', 'success');
}

async function deleteVehicle(id) {
  const vehicle = state.vehicles.find((item) => Number(item.id) === Number(id));
  if (!vehicle) return;
  if (!window.confirm(`Excluir o veículo ${vehicle.placa}?`)) return;
  await api(`/veiculos/${id}`, { method: 'DELETE' });
  state.vehicles = state.vehicles.filter((item) => Number(item.id) !== Number(id));
  render();
  toast('Veículo removido.', 'success');
}

async function installApp() {
  if (!state.deferredPrompt) {
    toast('No Chrome Android, use o menu ⋮ e toque em “Instalar app”.');
    return;
  }
  const prompt = state.deferredPrompt;
  state.deferredPrompt = null;
  await prompt.prompt();
  await prompt.userChoice;
  render();
}

async function logout() {
  try {
    await api('/auth/logout', { method: 'POST' });
  } catch {
    // Mesmo offline, o token local deve ser apagado.
  }
  clearAuth();
  state.bootError = '';
  navigate('login');
  toast('Você saiu da conta.');
}

function firstName(name) {
  return String(name || '').trim().split(/\s+/)[0] || 'motorista';
}

/* ---------------- poll / countdown ---------------- */

export { handleClick, handleSubmit, handleChange, refreshCurrentRoute, topUp, renewSession, endSession, toggleAutoRenewal, markNotificationRead, markAllNotificationsRead, deleteVehicle, installApp, logout, useLocation };
