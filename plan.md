# Estaciona Fácil — Backend MVP + Android PWA Plan

> Status: implemented in `backend/` and `backend/public/app/`. Test suite: 83 tests, 361 assertions, 95.7% line coverage, Pint clean.

## 1. Product context

The product docs in `docs/` describe the rotating-parking problem in Belo Horizonte:

- ~101k rotating-parking spaces; ~70k drivers fined in the first four months of the year.
- Drivers forget to activate/renew the rotativo during meetings, or the official apps fail (offline, payment not confirmed, wrong remaining time).
- Target user: office workers commuting by car from Contagem, Betim, Vespasiano, Lajedo, Tirol, etc. to Savassi/Funcionários.
- Value proposition: automatic activation/renewal, a map of available 2h/5h spots, server-side processing independent of phone signal, and a simpler prepaid wallet.

The MVP must prove the core loop: register → add vehicle → top up wallet → find a nearby area → start a rotativo → **the server renews each period automatically** → receive notifications → end the session.

Reference pattern: `/home/davi/PhpstormProjects/tp-testes/backend` — Laravel 13 API, Sanctum tokens, `app/Http/Controllers/Api` (+ `Api/Admin`), Portuguese table/field names, `#[Fillable]` attributes, migrations, seeders, factories, PHPUnit 12, `AdminMiddleware`. The new backend reuses that skeleton and conventions.

## 2. Decisions

| Topic | Decision |
|---|---|
| Location | `backend/` inside `estaciona-facil`; docs untouched. The Android PWA is served by the backend from `public/app/`, with no separate frontend server or build step. |
| Stack | PHP 8.4 in Docker, Laravel 13, Sanctum 4, PHPUnit 12, MySQL 8.4 dev, SQLite `:memory:` tests, Laravel scheduler. |
| Environment | Host PHP lacks `mbstring`/`curl`/`dom`/PDO drivers, so all PHP/composer/artisan/test commands run through Docker. |
| Scaffold | Tracked skeleton of the reference backend, with the optativas/avaliações domain removed and `User`/routes/config rewritten. |
| Auth | Sanctum bearer tokens; roles `motorista` (default) and `admin` (seeded only). |
| Auto-renewal | Core behavior, enabled by default; one full period per cycle, server-side, until max stay/closing/area inactive/insufficient balance. |
| Money | Integer cents; no floats. Prices are illustrative. |
| Time | `APP_TIMEZONE=America/Sao_Paulo`; API timestamps ISO-8601; no overnight sessions. |
| Rotativo API | `RotativoBhApi` contract; `MockRotativoBhApi` default; no network. Real HTTP adapter is future work. |
| Map data | Seeded local area catalog + deterministic simulated occupancy (`fonte: "mock"`). No real vacancy feed. |
| Responses | Raw JSON; standard Laravel validation errors; `{message, codigo}` for business errors; Laravel paginator. |
| Docs | README/API docs in Portuguese; this plan in English. |

## 3. Architecture

```
PWA Android (servida em /app/)
        │ Bearer token (start/stop/top-up; renewal needs no client)
        ▼
routes/api.php
  ├─ Auth / Veículos / Carteira / Áreas / Sessões / Notificações
  └─ Admin (AdminMiddleware)
        │
        ▼
Controllers (thin, inline validation) ──► Services
                                           ├─ TarifaService
                                           ├─ CarteiraService
                                           ├─ SessaoEstacionamentoService
                                           ├─ NotificacaoService
                                           ├─ OcupacaoSimuladaService
                                           └─ RotativoBhApi (mock)
                                                    │
scheduler (every minute) ─ rotativo:processar ─────┘
```

Directory layout:

```
backend/
  app/
    Console/Commands/ProcessarRotativo.php
    Contracts/RotativoBhApi.php
    Enums/{StatusSessao,TipoEvento,TipoTransacao}.php
    Exceptions/RegraDeNegocioException.php
    Http/Controllers/Api/{Auth,Veiculo,Area,Carteira,Sessao,Notificacao}Controller.php
    Http/Controllers/Api/Admin/{Area,Sessao,Transacao}Controller.php
    Http/Middleware/AdminMiddleware.php
    Models/{User,Veiculo,AreaEstacionamento,Carteira,TransacaoCarteira,SessaoEstacionamento,EventoSessao,Notificacao}.php
    Services/{Carteira,SessaoEstacionamento,Tarifa,Notificacao,OcupacaoSimulada}Service.php
    Services/Rotativo/{MockRotativoBhApi.php,DTO/*,RotativoIndisponivelException.php}
    Support/{Placa,Geo}.php
  config/rotativo.php
  database/{migrations,seeders,factories}
  routes/{api.php,console.php}
  tests/{Unit,Feature}
  Dockerfile, compose.yaml, phpunit.xml, README.md
.github/workflows/backend-tests.yml
docs/api.md
plan.md
```

`Cursos/Professores/Optativas/Avaliações` map to `Áreas/Veículos/Sessões/Eventos`. Controllers stay thin; business rules live in services.

## 4. Data model

All tables have `created_at`/`updated_at` unless noted. Portuguese names, explicit `$table`, `#[Fillable]`, `#[Hidden]` for secrets.

| Table | Main fields | Notes |
|---|---|---|
| `users` | `name`, `email` unique, `password`, `telefone` nullable, `role` default `motorista` | Added via migration; role indexed. |
| `veiculos` | `user_id` FK, `placa` unique, `marca`, `modelo`, `cor`, `ativo` | Plate normalized uppercase; owner-only. |
| `areas_estacionamento` | `codigo` unique, `nome`, `bairro`, `logradouro`, `latitude`, `longitude`, `vagas_totais`, `minutos_por_periodo`, `duracao_maxima_minutos`, `preco_periodo_centavos`, `abre_as`, `fecha_as`, `ativo` | Local/mock catalog; 2h/5h examples. |
| `carteiras` | `user_id` unique, `saldo_centavos` bigint | One per user, created on register. |
| `transacoes_carteira` | `carteira_id`, `tipo` (`recarga`/`debito`), `valor_centavos` signed, `saldo_apos_centavos`, `descricao`, `referencia_*`, `chave_idempotencia` | Append-only ledger; unique `(carteira_id, chave_idempotencia)`. |
| `sessoes_estacionamento` | `user_id`, `veiculo_id`, `area_id`, `status`, `placa_snapshot`, `referencia_externa`, `iniciada_em`, `expira_em`, `encerrada_em`, `renovacao_automatica`, `renovacoes`, `valor_total_centavos`, `aviso_expiracao_enviado_em`, `ultima_renovacao_em` | Indexes on status/expiry and owner; one active session per vehicle enforced in service. |
| `eventos_sessao` | `sessao_id`, `tipo`, `minutos`, `valor_centavos`, `referencia_externa`, `mensagem`, `dados` json | Audit trail; `created_at` only. |
| `notificacoes` | `user_id`, `sessao_id` nullable, `tipo`, `titulo`, `mensagem`, `dados` json, `lida_em` | Renewal success/failure, expiry, warning. |

Enums: `StatusSessao` (ativa/expirada/encerrada), `TipoEvento` (ativacao/renovacao/renovacao_falha/encerramento/falha_encerramento/expiracao/aviso_expiracao), `TipoTransacao` (recarga/debito).

Seed data:

- Admin `admin@estacionafacil.test` / `password`; motorista `motorista@estacionafacil.test` / `password` (wallet R$50, vehicles `ABC1D23` and `DEF5678`).
- 10 illustrative areas in Savassi, Funcionários, Lourdes and Centro; 2h/5h; 20–80 spots; R$5–6 per 60-min period; 08:00–18:00. No sessions seeded.

## 5. Business rules

### Auth
- Register: name, unique email, confirmed password min 8, optional phone; role forced to `motorista`; wallet created in the same transaction; returns user + token.
- Login issues a Sanctum token; invalid credentials return 422.
- `me` returns user + wallet; `logout` revokes the current token.
- Auth endpoints throttled at 10 req/min per IP.

### Vehicles
- Normalize plate (uppercase, strip separators); accept old (`ABC1234`) and Mercosul (`ABC1D23`); unique after normalization.
- Owner-only; foreign resources return 404.
- Delete blocked with any session; inactive vehicles cannot start a session.

### Areas and simulated occupancy
- Public list only active areas; optional `lat`/`lng` (both required together), `raio_metros` 100–10000, `search`.
- Haversine distance computed in PHP, radius filter, sort by distance; otherwise by name.
- Occupancy: `45 + (crc32($codigo.'|'.now('YmdH')) % 51)` → 45–95%; `vagas_livres = floor(vagas_totais * (100 - ocupacao) / 100)`; `fonte = "mock"`.
- Admin CRUD validates coordinates, opening < closing, max stay multiple of period, price/spots ranges. Delete blocked if area has sessions; deactivate instead.

### Wallet
- Top-up 1000–100000 cents; methods `pix`/`cartao`; immediate simulated credit; optional idempotency key returns the existing transaction (200) instead of crediting twice.
- Debits only through session services; wallet row locked; negative balance impossible.
- `GET /carteira` returns balance + latest 10 transactions; `GET /carteira/transacoes` is paginated.
- No refunds in MVP.

### Starting a session
Input: `veiculo_id`, `area_id`, `minutos` (default area period), `renovacao_automatica` default **true**.

Inside one transaction:

1. Lock/verify vehicle ownership and active status.
2. Reject an existing active session for the vehicle (`SESSAO_ATIVA_EXISTENTE`).
3. Verify area active; now inside opening hours; now + minutes <= closing (`FORA_DO_HORARIO`).
4. `minutos` multiple of period and between period and max stay; price = periods × period price.
5. Debit wallet (`SALDO_INSUFICIENTE` if needed).
6. Call `RotativoBhApi::ativar()`; on failure roll back session/debit and return 502.
7. Create session, activation event; return 201 with area.

### Automatic renewal per period (core)
- Defaults on; server-side; no client request needed.
- Scheduler runs `rotativo:processar` every minute.
- Due window: `expira_em > now` and `expira_em <= now + 10 min` (configurable).
- One renewal = one full period (`minutos_por_periodo`, 60 min); `nova_expiracao = expira_em + period` (early renewal preserves time).
- Re-check window/state under row lock; a second run in the same minute is a no-op.
- Keeps renewing until max stay (`iniciada_em + duracao_maxima_minutos`), closing time, area inactive, insufficient balance, or external failure.
- On success: debit, extend expiry, increment `renovacoes`, add period price to total, set `ultima_renovacao_em`, clear expiry warning, create `renovacao` event and `renovacao_sucesso` notification.
- On business failure: no charge/extension; `renovacao_falha` event; one notification; auto-renewal paused. Driver can top up and re-enable.
- On external failure: no charge/extension; event; at most one `renovacao_falha_externa` notification per session; auto-renewal stays on for the next minute.
- No retroactive renewal after expiry.
- Manual `POST /sessoes/{id}/renovar` uses the same service as a fallback.
- `PATCH /sessoes/{id}` toggles auto-renewal while active; end disables it.

Worked examples (enough operating window):

- **2h area:** start 60 min at 09:00 → expires 10:00; renew at 09:50 → 11:00; max reached, no further renewal; expires 11:00.
- **5h area:** start 60 min at 09:00 → renewals at 09:50, 10:50, 11:50, 12:50 → expires 14:00; 4 renewals, 5 periods, then max reached.
- **Full max upfront:** start with 120/300 min; no renewal needed.
- **Insufficient balance at 09:50:** no renewal, auto paused, notification with 10 minutes left; after top-up, re-enable or renew manually.

### Expiry and warnings (`rotativo:processar`)
1. Renew auto sessions due within the window (skipping sessions already at max).
2. Warn active manual sessions once when `expira_em <= now + 15 min`; record `aviso_expiracao_enviado_em`.
3. Mark active sessions with `expira_em <= now` as `expirada`; create event + notification.
4. Log counts; one session failure never aborts the run. Scheduler uses `withoutOverlapping()`.

### Ending
- Only active sessions; disable auto-renewal first.
- Call mock `encerrar()`; on success mark `encerrada`, set `encerrada_em`, create event; no refund.
- On external failure: keep active (auto off), create `falha_encerramento` event, return 502 for retry.
- Expired sessions are read-only (`SESSAO_NAO_ATIVA`).

### Notifications
- Own notifications, optional unread filter, pagination, unread count.
- Mark one/all read, idempotent.
- Types: `renovacao_sucesso`, `renovacao_falha_saldo`, `renovacao_falha_limite`, `renovacao_falha_externa`, `sessao_a_expirar`, `sessao_expirada`.

### Errors
| HTTP | Code | Situation |
|---|---|---|
| 401 | — | Missing/invalid token |
| 403 | `NAO_AUTORIZADO` | Non-admin on `/admin/*` |
| 404 | — | Foreign/missing resource |
| 422 | — | Validation error |
| 422 | `SALDO_INSUFICIENTE` | Wallet too low |
| 422 | `SESSAO_ATIVA_EXISTENTE` | Vehicle already parked |
| 422 | `FORA_DO_HORARIO` | Outside window/closing cap |
| 422 | `LIMITE_PERMANENCIA` | Max stay reached |
| 422 | `AREA_INATIVA` | Area deactivated |
| 422 | `SESSAO_NAO_ATIVA` | Renew/end inactive session |
| 422 | `VEICULO_INATIVO` | Inactive vehicle |
| 422 | `VEICULO_COM_SESSOES` / `AREA_COM_SESSOES` | Delete blocked |
| 502 | `ROTATIVO_INDISPONIVEL` | Mock/external failure |

`RegraDeNegocioException` and `RotativoIndisponivelException` are rendered in `bootstrap/app.php`.

## 6. Mock BH rotativo integration

Contract:

```php
public function ativar(AtivacaoRotativo $ativacao): TicketRotativo;
public function renovar(string $referencia, int $minutos): TicketRotativo;
public function encerrar(string $referencia): void;
```

DTOs: `AtivacaoRotativo` (plate, area code, minutes); `TicketRotativo` (reference, status). The local service owns expiry calculations.

`MockRotativoBhApi`:

- Bound by `AppServiceProvider` when `config('rotativo.driver') === 'mock'`.
- References like `MOCK-BH-SAV-001-<ULID>`; renew keeps the reference; end is a no-op.
- Reads failure flags at call time: `ROTATIVO_MOCK_FALHAR_ATIVACAO`, `..._RENOVACAO`, `..._ENCERRAMENTO`.
- Throws `RotativoIndisponivelException`; no network calls.
- Unknown driver fails fast at binding.
- Future HTTP adapter only needs to implement the contract and change the binding/config.

## 7. API surface

All raw JSON; timestamps ISO-8601; money in cents; paginated lists use the Laravel shape.

| Method | Path | Auth | Purpose |
|---|---|---|---|
| POST | `/api/auth/register` | public | Register motorista + wallet |
| POST | `/api/auth/login` | public | Token |
| GET | `/api/auth/me` | token | User + wallet |
| POST | `/api/auth/logout` | token | Revoke token |
| GET/POST | `/api/veiculos` | token | List/create vehicles |
| GET/PATCH/DELETE | `/api/veiculos/{id}` | token | Show/update/delete |
| GET | `/api/areas` | public | Active areas + mock occupancy |
| GET | `/api/areas/{id}` | public | Area detail |
| GET | `/api/carteira` | token | Balance + latest transactions |
| POST | `/api/carteira/recargas` | token | Simulated top-up |
| GET | `/api/carteira/transacoes` | token | Ledger |
| GET/POST | `/api/sessoes` | token | List/start |
| GET | `/api/sessoes/atual` | token | Active or null |
| GET | `/api/sessoes/{id}` | token | Detail + events |
| PATCH | `/api/sessoes/{id}` | token | Toggle auto-renewal |
| POST | `/api/sessoes/{id}/renovar` | token | Manual fallback |
| POST | `/api/sessoes/{id}/encerrar` | token | End |
| GET | `/api/notificacoes` | token | List + unread count |
| PATCH | `/api/notificacoes/{id}/lida` | token | Mark read |
| POST | `/api/notificacoes/ler-todas` | token | Mark all |
| GET/POST | `/api/admin/areas` | admin | List/create areas |
| PATCH/DELETE | `/api/admin/areas/{id}` | admin | Update/delete |
| GET | `/api/admin/sessoes` | admin | Filtered sessions |
| GET | `/api/admin/transacoes` | admin | Filtered ledger |

Detailed examples and error codes: [`docs/api.md`](docs/api.md).

### 7.1 Android PWA (phase 2, implemented)

The driver app is a buildless PWA served by Laravel from `backend/public/app/`:

- `index.html`, `manifest.json`, `sw.js`, PNG icons, modular CSS under `css/` (tokens, layout, components, home, auth, areas, session, account, utilities) and modular JS under `js/core`, `js/services`, `js/ui` and `js/actions.js`.
- Screens: login/register, home (wallet, active session countdown, shortcuts), areas/map with mock occupancy, session detail/renew/end, wallet/top-up, notifications and profile/vehicles.
- Same-origin API, Sanctum bearer token stored in `localStorage`; 401 clears the session.
- Service worker caches only the app shell; `/api/*` always goes to the network.
- `beforeinstallprompt` drives an install button; Android installation requires HTTPS or localhost.
- `adb reverse tcp:8000 tcp:8000` lets a USB-connected Android phone open `http://localhost:8000/app/` as a secure context for PWA testing.
- `GET /` redirects to `/app/`; `routes/web.php` handles the redirect.
- Auto-renewal remains entirely server-side; the PWA only displays state and notifications.
- No admin UI in this phase.


## 8. Tests and quality

Unit:

- `TarifaServiceTest`: pricing, max stay, closing cap, invalid minutes, inactive area.
- `OcupacaoSimuladaServiceTest`: deterministic occupancy, ranges.
- `CarteiraServiceTest`: credit/debit, insufficient, ledger consistency, idempotency.
- `PlacaTest`: normalization and formats.
- `MockRotativoBhApiTest`: references, success, failure flags.

Feature:

- `AuthTest`, `VeiculoTest`, `AreaTest`, `CarteiraTest`, `SessaoTest`.
- `RotativoCommandTest`: window, idempotency, 2h/5h multi-renewal, insufficient balance, external failure, warnings, expiry.
- `NotificacaoTest`, `AdminTest`.

Current result: **83 tests, 361 assertions, 95.7% line coverage**, Pint clean. CI workflow at `.github/workflows/backend-tests.yml` runs tests/coverage when the repo is pushed to GitHub. The PWA was also exercised in headless Chrome: manifest valid, service worker registered, login, dashboard, map, start-session modal and session start all rendered without console errors.

## 9. Implementation steps (completed)

0. Saved this plan; created API docs skeletons.
1. Reused reference Laravel 13 skeleton; removed old domain; updated Dockerfile (pdo_sqlite, xdebug), Compose (MySQL, scheduler, isolated network), env/timezone/phpunit.
2. Created migrations, models/enums, factories, seeders.
3. Implemented auth, wallet, vehicles, areas, sessions, notifications, admin.
4. Implemented mock rotativo contract and per-period auto-renewal command.
5. Added tests, docs, CI, and ran the Docker end-to-end flow.
6. Added the buildless Android PWA in `public/app/` with login, map, wallet, session, notifications and profile screens; validated manifest, service worker, mobile layout, and start/end flows in headless Chrome.

## 10. Acceptance criteria

- [x] `docker compose up -d` yields API on `http://localhost:8000`, MySQL healthy, scheduler running.
- [x] `migrate:fresh --seed` creates 2 demo users, 10 areas, wallets/vehicles.
- [x] Core flow works: login → top up → areas → start → renewal → notification → end.
- [x] Auto-renewal on by default; 5h session renews 4 times to 300 min; 2h session renews once to 120 min; no client action required.
- [x] Renewal 10 min before expiry, full period, early renewal preserves time.
- [x] Insufficient balance, duplicate active session, invalid plate, out-of-hours, foreign resources and admin 403 behave as specified.
- [x] Mock failures return 502 without money movement; renewal failures pause/retry per rules.
- [x] 83 tests pass; coverage 95.7%; Pint clean; no real external calls.
- [x] PWA is served at `/app/`, has a valid manifest/service worker, and covers login, map, wallet, session, notifications and profile on a mobile viewport.
- [x] `plan.md`, `backend/README.md`, `docs/api.md`, `.env.example`, CI workflow present.

## 11. Out of scope / follow-ups

- Real Prodabel/BHTrans integration, official credentials/codes/tariffs.
- Real payments/PSP, refunds, invoices, auto top-up.
- Push/email/SMS/WhatsApp notifications.
- App nativo Android (Kotlin/Java), Vue/Quasar or app-store packaging; the Android PWA is already delivered. A separate admin web UI is also future work.
- Crowdsourced/predictive map, live vacancy feed, geofencing, mobile offline queue.
- Fines/Detran/towing/monthly plans/B2B.
- Password reset, email verification, 2FA, social login, vehicle transfer.
- Soft deletes/LGPD tooling, observability, queues/horizontal scaling.
- OpenAPI/Swagger (markdown API docs instead).

Main risks: real API is undocumented, so the adapter contract may evolve; mock occupancy/prices are illustrative; SQLite tests do not exercise MySQL row-lock behavior (run the MySQL smoke test); scheduler reliability depends on the container staying up.
