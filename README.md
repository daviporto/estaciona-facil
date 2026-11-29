# Estaciona Fácil

MVP para automatizar o estacionamento rotativo de Belo Horizonte: o servidor ativa e **renova o rotativo por período** sem depender de o motorista lembrar ou estar com sinal no celular.

O projeto tem duas partes:

- **Backend** em Laravel 13 + Sanctum, com integração mockada ao Rotativo de BH, carteira de créditos, sessões, notificações e endpoints administrativos.
- **App Android (PWA)** em HTML/CSS/JS puro, sem build, servido pelo próprio Laravel em `/app/`. Pode ser instalado pelo Chrome Android e continua com o acompanhamento da sessão e a renovação automática do backend.

## Rodar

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

Abra **http://localhost:8000/app/** (a raiz `/` redireciona para o app). API em `http://localhost:8000/api`; health check em `/up`.

Para instalar no Android, use o menu **⋮ → Instalar app** no Chrome. A instalação completa exige HTTPS ou localhost; via USB, use `adb reverse tcp:8000 tcp:8000` e abra `http://localhost:8000/app/` no celular.

### Conta demo

| Perfil | E-mail | Senha |
|---|---|---|
| Motorista | `motorista@estacionafacil.test` | `password` |
| Administrador | `admin@estacionafacil.test` | `password` |

O motorista demo começa com R$ 50,00 e os veículos `ABC1D23` e `DEF5678`.

## Documentação

- [Plano do backend + PWA](plan.md)
- [Como rodar, mock e regras](backend/README.md)
- [Contrato da API](docs/api.md)
- [Estrutura interna da PWA](backend/public/app/README.md)

## Testes

```bash
cd backend
docker compose run --rm --no-deps app php artisan test
docker compose run --rm --no-deps -e XDEBUG_MODE=coverage app php artisan test --coverage --min=70
docker compose run --rm --no-deps app vendor/bin/pint --test
```

Estado atual: 83 testes, 361 asserções, 95,7% de cobertura de linhas e Pint limpo. A PWA foi exercitada em Chrome headless com viewport Android, incluindo login, mapa, modal de ativação e início de sessão.

## Limites desta versão

- Integração real com Prodabel/BHTrans, pagamentos reais, push/e-mail/SMS e multas ficam fora do MVP.
- O mapa e os preços são simulados.
- O app não tem painel administrativo; a administração está na API.
