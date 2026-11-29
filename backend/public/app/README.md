# Estaciona Fácil — App Android (PWA)

App do motorista em **HTML/CSS/JS puro**, sem build, sem framework e sem dependências npm. É servido pelo Laravel em `/app/` e pode ser instalado no Chrome Android.

## Estrutura

```
app/
  index.html              # shell, links de CSS e ponto de entrada do módulo
  app.js                  # bootstrap, rotas, render, timers e service worker
  manifest.json           # manifest PWA
  sw.js                   # cache do app shell; API sempre vai para a rede
  css/
    tokens.css            # variáveis, reset e tipografia
    layout.css            # shell, topbar e bottom nav
    components.css        # cards, botões, formulários, modal, toast, empty
    home.css              # início: carteira, atalhos e herói da sessão
    auth.css              # login e cadastro
    areas.css             # mapa e cards de área
    session.css           # detalhe da sessão e histórico
    account.css           # carteira, notificações, perfil e veículos
    utilities.css         # utilidades, animações, responsividade
  js/
    actions.js            # click/submit/change e ações do usuário
    core/
      api.js              # fetch, ApiError, tradução de erros
      dom.js              # helpers $ e $$
      format.js           # dinheiro, datas, prazos, texto
      icons.js            # ícones SVG inline
      runtime.js          # callbacks do shell (evita imports circulares)
      state.js            # estado compartilhado, token e rota
      toast.js            # toast global
    services/
      data.js             # loadCore, áreas, carteira, notificações, sessão
    ui/
      chrome.js           # topbar, nav, splash, erro de boot
      auth.js
      home.js
      areas.js
      session.js
      wallet.js
      notifications.js
      profile.js
      modal.js            # bottom sheet de ativação
      forms.js            # erros inline de formulário
      screens.js          # mapa rota → tela
      components/
        session-hero.js
```

## Fluxo de dependências

```
app.js
  ├─ actions.js ──► services/data.js ──► core/api.js ──► core/state.js
  │                 ├─ ui/modal.js ──► core/runtime.js
  │                 ├─ ui/forms.js
  │                 └─ core/toast.js
  ├─ ui/screens.js ──► ui/{auth,home,areas,session,wallet,notifications,profile}.js
  ├─ ui/chrome.js
  └─ core/{state,runtime,api}.js
```

`core/runtime.js` guarda `render`, `navigate`, `boot` e `clearAuth` preenchidos pelo `app.js`. Assim, `actions.js` e `modal.js` conseguem navegar/renderizar sem importar o entrypoint (sem imports circulares).

## Como adicionar uma tela

1. Crie o módulo em `js/ui/minha-tela.js` exportando `screenMinhaTela()`.
2. Registre no mapa `js/ui/screens.js` e em `ROUTES` (`js/core/state.js`).
3. Adicione o link de navegação no `index.html` ou um botão com `data-action="nav" data-route="minha-tela"`.
4. Adicione o arquivo em `SHELL` no `sw.js` e **suba a versão de `CACHE`**.
5. Adicione os estilos em um dos arquivos de `css/`; se criar um novo, inclua o `<link>` no `index.html` e no `SHELL`.

## Convenções

- Sem `innerHTML` com dado de usuário sem `esc()`.
- Ações assíncronas usam `data-action`/`data-form` e são tratadas em `js/actions.js`.
- Rotas por hash (`#/home`, `#/areas`, …), então funcionam no service worker e em qualquer host estático.
- CSS é carregado na ordem: tokens → layout → components → home → auth → areas → session → account → utilities. Regras de `utilities.css` vencem no final.
- `sw.js` nunca cacheia `/api/*`; só cacheia o shell. Para atualizar o app instalado, incremente `CACHE` (`estaciona-facil-v4` etc.).

## PWA

- Manifest: `/app/manifest.json`
- Service worker: `/app/sw.js`, escopo `/app/`
- Instalação: HTTPS ou localhost. Em celular físico via USB:
  ```bash
  adb reverse tcp:8000 tcp:8000
  # abrir http://localhost:8000/app/
  ```
- Em rede local HTTP o app abre, mas instalação/offline podem ser bloqueados pelo Chrome.

## Teste rápido manual

```bash
curl -s http://localhost:8000/app/ | head
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8000/app/app.js
```

Em Chrome headless, o manifest não deve ter erros, o service worker deve registrar em `/app/` e o login demo deve abrir a home com `R$ 50,00`.
