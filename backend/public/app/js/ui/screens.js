/* Mapa de rotas para telas. */

import { screenAreas } from './areas.js';

import { screenLogin } from './auth.js';

import { screenCarteira } from './wallet.js';

import { screenHome } from './home.js';

import { screenNotificacoes } from './notifications.js';

import { screenPerfil } from './profile.js';

import { screenSessao } from './session.js';

export const SCREENS = {

  login: screenLogin,

  home: screenHome,

  areas: screenAreas,

  sessao: screenSessao,

  carteira: screenCarteira,

  notificacoes: screenNotificacoes,

  perfil: screenPerfil,

};
