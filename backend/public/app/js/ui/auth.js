/* Tela de login e cadastro. */

import { svg } from '../core/icons.js';

import { state } from '../core/state.js';

function screenLogin() {
  const isRegister = state.authMode === 'register';

  return `<section class="auth">
    <div class="auth-hero">
      <span class="logo-mark logo-mark-lg" aria-hidden="true">P</span>
      <h1>Estacione sem <em>susto.</em></h1>
      <p>O rotativo de BH renovado sozinho, a cada período. Você cuida do trabalho; o app cuida do tempo.</p>
      <div class="feature-chips">
        <span class="chip">${svg('clock')} Renovação automática</span>
        <span class="chip">${svg('map')} Mapa de vagas</span>
        <span class="chip">${svg('shield')} Sem multa por esquecimento</span>
      </div>
    </div>

    <div class="card auth-card">
      <div class="segmented" role="tablist" aria-label="Entrar ou criar conta">
        <button type="button" class="${!isRegister ? 'active' : ''}" data-action="auth-mode" data-mode="login">Entrar</button>
        <button type="button" class="${isRegister ? 'active' : ''}" data-action="auth-mode" data-mode="register">Criar conta</button>
      </div>

      ${isRegister ? formRegister() : formLogin()}
    </div>

    <div class="demo-hint">
      ${svg('spark')}
      <span><strong>Conta demo:</strong> motorista@estacionafacil.test<br>Senha: password</span>
    </div>
  </section>`;
}

function formLogin() {
  return `<form data-form="login" novalidate>
    <label class="field">
      <span>E-mail</span>
      <input class="input" id="login-email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="voce@exemplo.com" required>
    </label>
    <label class="field">
      <span>Senha</span>
      <input class="input" id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Sua senha" required>
    </label>
    <div class="auth-actions">
      <button class="btn btn-primary btn-lg btn-block" type="submit">Entrar</button>
      <button class="btn btn-secondary btn-block" type="button" data-action="demo-login">Usar conta demo</button>
    </div>
  </form>`;
}

function formRegister() {
  return `<form data-form="register" novalidate>
    <label class="field">
      <span>Nome</span>
      <input class="input" name="name" type="text" autocomplete="name" placeholder="Seu nome" required>
    </label>
    <label class="field">
      <span>E-mail</span>
      <input class="input" name="email" type="email" autocomplete="email" inputmode="email" placeholder="voce@exemplo.com" required>
    </label>
    <label class="field">
      <span>Telefone <small class="muted">(opcional)</small></span>
      <input class="input" name="telefone" type="tel" autocomplete="tel" inputmode="tel" placeholder="(31) 99999-0000">
    </label>
    <label class="field">
      <span>Senha</span>
      <input class="input" name="password" type="password" autocomplete="new-password" placeholder="Mínimo de 8 caracteres" minlength="8" required>
    </label>
    <label class="field">
      <span>Confirmar senha</span>
      <input class="input" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Repita a senha" minlength="8" required>
    </label>
    <div class="auth-actions">
      <button class="btn btn-primary btn-lg btn-block" type="submit">Criar minha conta</button>
    </div>
    <p class="hint mt-12">Ao criar a conta, sua carteira começa com R$ 0,00. Você pode adicionar créditos depois.</p>
  </form>`;
}

/* ---------------- home ---------------- */

export { screenLogin, formLogin, formRegister };
