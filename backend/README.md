# Estaciona Fácil — Backend MVP

API Laravel 13 para o **Estaciona Fácil**, uma plataforma de automação do estacionamento rotativo de Belo Horizonte. O MVP cobre o fluxo principal do produto: o motorista cadastra o veículo, consulta áreas próximas, coloca créditos na carteira, ativa o rotativo e o servidor **renova automaticamente cada período** até o limite da via, sem depender do celular do usuário.

> **Integração mockada:** a API do Rotativo de BH (Prodabel/BHTrans) ainda não é pública. Por isso, o MVP usa `MockRotativoBhApi` atrás do contrato `RotativoBhApi`. Nenhuma chamada externa é feita; a troca para uma implementação HTTP real é feita apenas no binding do `AppServiceProvider`.

## Stack

- PHP 8.4, Laravel 13 e Laravel Sanctum 4
- MySQL 8.4 no ambiente Docker; SQLite `:memory:` nos testes
- PHPUnit 12, Laravel Pint
- Laravel Scheduler (serviço `scheduler` do Compose) rodando `rotativo:processar` a cada minuto
- Docker + Docker Compose
- PWA mobile-first em HTML/CSS/JS puro (sem build)

> O PHP da máquina host pode não ter as extensões necessárias. Todos os comandos abaixo assumem execução via Docker.

## Como subir

```bash
cd backend

cp .env.example .env

docker compose build app
docker compose run --rm --no-deps app composer install
docker compose run --rm --no-deps app php artisan key:generate

docker compose up -d mysql
docker compose run --rm --no-deps app php artisan migrate:fresh --seed

docker compose up -d app scheduler
```

A API fica em `http://localhost:8000` e o health check em `http://localhost:8000/up`. O CORS libera `http://localhost:9000` e `http://localhost:5173` por padrão; ajuste `FRONTEND_URLS` no `.env` para o endereço do frontend.

Se a porta 8000 estiver ocupada, altere `APP_PORT` no `.env`. O `COMPOSE_PROJECT_NAME=estaciona_facil` evita colisão com outros projetos Docker da máquina.

### Credenciais de demonstração

| Perfil | E-mail | Senha |
|---|---|---|
| Administrador | `admin@estacionafacil.test` | `password` |
| Motorista | `motorista@estacionafacil.test` | `password` |

O motorista demo já tem uma carteira com R$ 50,00 e dois veículos (`ABC1D23` e `DEF5678`).

## App Android (PWA)

O app do motorista é uma **PWA sem build**, feita com HTML/CSS/JS puro e servida pelo próprio Laravel em `/app/`. Não precisa de Node, Android Studio, APK ou loja de aplicativos.

- Abra `http://localhost:8000/app/`; a raiz `/` também redireciona para o app.
- Entre com a conta demo (`motorista@estacionafacil.test` / `password`).
- Telas: login/cadastro, início com sessão e contagem regressiva, mapa de áreas com ocupação mock, detalhe/renovação/encerramento da sessão, carteira, notificações e perfil com veículos.
- O app usa o mesmo domínio da API, então não há CORS no caminho normal.
- Arquivos: `public/app/index.html`, `manifest.json`, `sw.js`, ícones, CSS em `css/` (tokens, layout, componentes, home, auth, áreas, sessão, conta, utilidades) e JS em `js/` (core, services, ui e actions).
- Estrutura detalhada e convenções: [`public/app/README.md`](public/app/README.md).

### Instalar no Android

No Chrome Android, abra o app e use **menu ⋮ → Instalar app** (ou “Adicionar à tela inicial”). A instalação completa e o service worker exigem **HTTPS ou localhost**.

Para testar em um celular físico via USB, faça o encaminhamento da porta e abra o app pelo `localhost` do aparelho:

```bash
adb reverse tcp:8000 tcp:8000
# no Chrome do Android: http://localhost:8000/app/
```

Em uma rede local usando `http://192.168.x.x:8000`, o app abre normalmente, mas o Chrome pode bloquear a instalação e o modo offline. Para produção, publique atrás de HTTPS. O service worker guarda apenas o shell do app; chamadas de API continuam exigindo rede.

A renovação automática continua acontecendo no backend: o app só exibe o estado e as notificações.

## Fluxo principal

```bash
BASE=http://localhost:8000/api

# login
TOKEN=$(curl -s -X POST "$BASE/auth/login" \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"motorista@estacionafacil.test","password":"password"}' \
  | python3 -c 'import sys,json; print(json.load(sys.stdin)["token"])')

# mapa com vagas simuladas próximas à Savassi
curl "$BASE/areas?lat=-19.937&lng=-43.933&raio_metros=3000" -H 'Accept: application/json'

# recarga simulada de R$ 20,00
curl -X POST "$BASE/carteira/recargas" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"valor_centavos":2000,"metodo":"pix","chave_idempotencia":"demo-1"}'

# inicia uma sessão de 60 minutos com renovação automática (padrão)
curl -X POST "$BASE/sessoes" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"veiculo_id":1,"area_id":1,"minutos":60,"renovacao_automatica":true}'
```

A documentação completa dos endpoints, exemplos e códigos de erro está em [`../docs/api.md`](../docs/api.md).

## Renovação automática por período

O comportamento central do produto:

- A sessão nasce com `renovacao_automatica=true` por padrão.
- O scheduler roda `rotativo:processar` **a cada minuto**.
- Quando faltam **10 minutos** para expirar (`ROTATIVO_JANELA_RENOVACAO_MINUTOS`), o servidor compra **um período completo** (60 min nos seeds) e estende `expira_em` a partir do vencimento atual — sem perder os minutos já pagos.
- O ciclo se repete até:
  - atingir `duracao_maxima_minutos` da área (2h ou 5h);
  - ultrapassar o horário de fechamento;
  - a área ser desativada;
  - faltar saldo na carteira;
  - a API do rotativo ficar indisponível.
- Em falha de saldo/limite/horário, a renovação automática é **pausada**, o motorista recebe uma notificação e pode recarregar e reativar via `PATCH /api/sessoes/{id}`.
- Em falha externa temporária (`ROTATIVO_INDISPONIVEL`), a renovação continua ativa e o servidor tenta de novo no minuto seguinte, notificando uma única vez.
- O endpoint manual `POST /api/sessoes/{id}/renovar` existe como fallback, mas **não é necessário** para o fluxo normal.

Exemplo: área de 5h, sessão de 60 min iniciada às 09:00. As renovações ocorrem por volta de 09:50, 10:50, 11:50 e 12:50, levando a expiração a 14:00. A próxima tentativa pararia no limite de 300 minutos. Em uma área de 2h, há apenas uma renovação.

## Mock do Rotativo de BH

Configuração em `config/rotativo.php`:

```dotenv
ROTATIVO_DRIVER=mock
ROTATIVO_JANELA_RENOVACAO_MINUTOS=10
ROTATIVO_JANELA_AVISO_MINUTOS=15
ROTATIVO_MOCK_FALHAR_ATIVACAO=false
ROTATIVO_MOCK_FALHAR_RENOVACAO=false
ROTATIVO_MOCK_FALHAR_ENCERRAMENTO=false
```

- `MockRotativoBhApi` gera referências como `MOCK-BH-SAV-001-<ULID>`.
- As falhas são lidas em tempo de execução. Para simular instabilidade:

```bash
# edite o .env e reinicie
ROTATIVO_MOCK_FALHAR_RENOVACAO=true
docker compose restart app scheduler
```

- A ocupação do mapa também é simulada (`OcupacaoSimuladaService`): 45%–95% de ocupação, determinística por área/hora, com `fonte: "mock"` na resposta.
- Preços, áreas, capacidades e horários dos seeds são **ilustrativos**, não valores oficiais da prefeitura.

## Comandos úteis

```bash
# testes
docker compose run --rm --no-deps app php artisan test

# cobertura mínima de 70%
docker compose run --rm --no-deps -e XDEBUG_MODE=coverage app php artisan test --coverage --min=70

# estilo
docker compose run --rm --no-deps app vendor/bin/pint --test

# renovação manual do ciclo (mesmo comando do scheduler)
docker compose run --rm --no-deps app php artisan rotativo:processar

# logs do scheduler
docker compose logs -f scheduler

# recriar banco e seeds
docker compose run --rm --no-deps app php artisan migrate:fresh --seed

# shell
docker compose exec app php artisan tinker
```

## Estrutura

```
app/
  Console/Commands/ProcessarRotativo.php   # ciclo de renovação/expiração
  Contracts/RotativoBhApi.php              # fronteira da integração externa
  Http/Controllers/Api/                    # auth, veículos, áreas, carteira, sessões, notificações
  Http/Controllers/Api/Admin/              # áreas, sessões e transações
  Models/                                  # usuário, veículo, área, carteira, sessão, evento, notificação
  Services/                                # tarifa, carteira, sessão, ocupação, notificações
  Services/Rotativo/                       # mock + DTOs + exceção de indisponibilidade
database/
  migrations/ seeders/ factories/
routes/
  api.php                                  # endpoints
  console.php                              # agendamento do rotativo:processar
  web.php                                  # redireciona / para /app/
public/app/                                # PWA Android (HTML, CSS modular, JS modular)
tests/
  Unit/ Feature/
```

## Regras principais

- Dinheiro sempre em centavos (`int`), sem floats.
- Placas normalizadas e validadas nos formatos `ABC1234` e `ABC1D23`.
- Uma sessão ativa por veículo; acesso a recursos de outro usuário retorna 404.
- Sessões não atravessam o fechamento da área e não passam do limite de permanência.
- Recarga simulada é idempotente por `chave_idempotencia`.
- Datas na API são ISO-8601 (UTC); as regras de horário usam `America/Sao_Paulo`.
- Nenhum estorno/refund no MVP.

## Testes e qualidade

A suíte cobre autenticação, carteira, veículos, mapa, início/renovação/encerramento de sessão, falhas do mock, comando de renovação automática (2h e 5h), notificações e administração.

Estado atual: **83 testes, 361 asserções, 95,7% de cobertura de linhas**, Pint limpo.

## Fora do escopo deste MVP

- Integração real com Prodabel/BHTrans e credenciais oficiais
- Pagamento real (Pix/cartão/PSP), estorno, nota fiscal e recarga automática
- Notificações push/e-mail/SMS/WhatsApp
- App nativo Android (Kotlin/Java), Vue/Quasar ou publicação em loja; a PWA já cobre o uso no Android
- Mapa colaborativo/preditivo e feed real de vagas
- Multas, Detran, reboque, planos mensais e B2B
- Recuperação de senha, verificação de e-mail, 2FA, transferência de veículo
- Fila/worker e escalabilidade horizontal (o comando chama os services diretamente)
