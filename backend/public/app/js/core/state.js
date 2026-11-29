/* Estado compartilhado do app. */
export const TOKEN_KEY = 'estaciona.token';
export const VERSION = '1.0.0';
export const ROUTES = ['login', 'home', 'areas', 'sessao', 'carteira', 'notificacoes', 'perfil'];

export const state = {
  token: localStorage.getItem(TOKEN_KEY),
  user: null,
  vehicles: [],
  areas: [],
  areasNearby: false,
  nearbyLabel: '',
  session: null,
  sessionDetail: null,
  notifications: [],
  unread: 0,
  wallet: null,
  route: 'login',
  authMode: 'login',
  loading: false,
  bootError: '',
  areasLoading: false,
  notificationsLoading: false,
  walletLoading: false,
  showVehicleForm: false,
  modal: null,
  deferredPrompt: null,
  online: navigator.onLine,
  clockId: null,
  pollId: null,
  expiryRefreshId: null,
};

export function currentRoute() {
  const raw = (location.hash || '').replace(/^#\/?/, '').split('?')[0];
  if (ROUTES.includes(raw)) return raw;
  return state.token ? 'home' : 'login';
}

export function setToken(token) {
  state.token = token;
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

export function resetAuthState() {
  setToken(null);
  state.user = null;
  state.vehicles = [];
  state.session = null;
  state.sessionDetail = null;
  state.notifications = [];
  state.unread = 0;
  state.wallet = null;
  state.modal = null;
  state.showVehicleForm = false;
  state.authMode = 'login';
  state.expiryRefreshId = null;
  state.bootError = '';
  state.loading = false;
}

