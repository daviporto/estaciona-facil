# API — Estaciona Fácil

API REST do backend MVP. Base local: `http://localhost:8000/api`.

- Autenticação: **Bearer token** do Laravel Sanctum.
- Formato: JSON; timestamps em ISO-8601 (UTC).
- Dinheiro: sempre em **centavos** (`valor_centavos`, `saldo_centavos` etc.).
- Erros de validação usam o formato padrão do Laravel (`message` + `errors`).
- Erros de regra de negócio usam `{ "message": "...", "codigo": "..." }`.
- Listas administrativas, sessões, notificações e transações usam paginação do Laravel (`data`, `current_page`, `per_page`, `total`).

## Autenticação

```http
POST /api/auth/register
Content-Type: application/json

{
  "name": "Maria Silva",
  "email": "maria@exemplo.com",
  "telefone": "(31) 99999-0000",
  "password": "senha-segura",
  "password_confirmation": "senha-segura"
}
```

Retorna `201` com `user` (incluindo `carteira` com saldo `0`) e `token`. O `role` é sempre `motorista`; não é possível autopromover para admin no cadastro.

```http
POST /api/auth/login
Content-Type: application/json

{"email": "motorista@estacionafacil.test", "password": "password"}
```

Retorna `200` com `user` e `token`. Use o token em todas as rotas protegidas:

```http
Authorization: Bearer 1|...
Accept: application/json
```

| Método | Rota | Descrição |
|---|---|---|
| POST | `/auth/register` | Cadastro de motorista + carteira |
| POST | `/auth/login` | Login |
| GET | `/auth/me` | Usuário atual + carteira |
| POST | `/auth/logout` | Revoga o token atual |

## Áreas e mapa

```http
GET /api/areas?lat=-19.9370&lng=-43.9330&raio_metros=3000&search=Savassi
```

- Rota pública.
- `lat`/`lng` devem ser enviados juntos; `raio_metros` padrão 3000 (100–10000).
- Sem coordenadas, retorna todas as áreas ativas ordenadas por nome.
- Com coordenadas, calcula distância (Haversine), filtra pelo raio e ordena por distância.
- Cada área traz `vagas_totais`, `vagas_livres`, `ocupacao_percentual`, `atualizado_em` e `fonte: "mock"`.

```json
[
  {
    "id": 1,
    "codigo": "BH-SAV-001",
    "nome": "Rua Pernambuco",
    "bairro": "Savassi",
    "logradouro": "Rua Pernambuco, entre Av. Getúlio Vargas e Rua Antônio de Albuquerque",
    "latitude": -19.937,
    "longitude": -43.933,
    "vagas_totais": 40,
    "minutos_por_periodo": 60,
    "duracao_maxima_minutos": 120,
    "preco_periodo_centavos": 500,
    "abre_as": "08:00",
    "fecha_as": "18:00",
    "vagas_livres": 7,
    "ocupacao_percentual": 82,
    "distancia_metros": 0,
    "fonte": "mock",
    "atualizado_em": "2026-11-22T17:12:00.000000Z"
  }
]
```

| Método | Rota | Descrição |
|---|---|---|
| GET | `/areas` | Áreas ativas + ocupação simulada |
| GET | `/areas/{id}` | Detalhe da área (404 se inativa) |

## Veículos

| Método | Rota | Descrição |
|---|---|---|
| GET | `/veiculos` | Lista os veículos do usuário |
| POST | `/veiculos` | Cadastra veículo |
| GET | `/veiculos/{id}` | Detalhe |
| PATCH | `/veiculos/{id}` | Atualiza |
| DELETE | `/veiculos/{id}` | Remove (bloqueado se houver sessões) |

```http
POST /api/veiculos
Authorization: Bearer ...

{"placa": "abc-1d23", "marca": "Fiat", "modelo": "Argo", "cor": "Branco"}
```

A placa é normalizada para `ABC1D23`. Formatos aceitos: `ABC1234` e `ABC1D23`. Veículo de outro usuário retorna `404`.

## Carteira

| Método | Rota | Descrição |
|---|---|---|
| GET | `/carteira` | Saldo + últimas 10 transações |
| POST | `/carteira/recargas` | Recarga simulada (Pix/cartão) |
| GET | `/carteira/transacoes` | Extrato paginado |

```http
POST /api/carteira/recargas
Authorization: Bearer ...

{
  "valor_centavos": 2000,
  "metodo": "pix",
  "chave_idempotencia": "recarga-2026-11-22-001"
}
```

- `valor_centavos`: 1000–100000.
- `metodo`: `pix` ou `cartao`.
- A recarga é **simulada** e creditada imediatamente.
- A mesma `chave_idempotencia` retorna `200` com `reutilizada: true` e não credita de novo.
- Nova recarga retorna `201`.

## Sessões de estacionamento

| Método | Rota | Descrição |
|---|---|---|
| GET | `/sessoes` | Lista paginada (`status`, `per_page`) |
| POST | `/sessoes` | Inicia sessão |
| GET | `/sessoes/atual` | Sessão ativa ou `{ "sessao": null }` |
| GET | `/sessoes/{id}` | Detalhe + eventos |
| PATCH | `/sessoes/{id}` | Liga/desliga renovação automática |
| POST | `/sessoes/{id}/renovar` | Renovação manual (fallback) |
| POST | `/sessoes/{id}/encerrar` | Encerra a sessão |

### Iniciar

```http
POST /api/sessoes
Authorization: Bearer ...

{
  "veiculo_id": 1,
  "area_id": 1,
  "minutos": 60,
  "renovacao_automatica": true
}
```

- `minutos` é opcional; padrão = `minutos_por_periodo` da área.
- Deve ser múltiplo do período e estar entre um período e `duracao_maxima_minutos`.
- A ativação exige saldo suficiente e horário compatível com a área.
- O valor é debitado da carteira e um evento `ativacao` é criado.
- `renovacao_automatica` é `true` por padrão.

`201 Created`:

```json
{
  "id": 10,
  "status": "ativa",
  "placa_snapshot": "ABC1D23",
  "referencia_externa": "MOCK-BH-SAV-001-01J...",
  "iniciada_em": "2026-11-22T17:12:00.000000Z",
  "expira_em": "2026-11-22T18:12:00.000000Z",
  "renovacao_automatica": true,
  "renovacoes": 0,
  "valor_total_centavos": 500,
  "area": { "id": 1, "codigo": "BH-SAV-001", "duracao_maxima_minutos": 120 }
}
```

### Renovação automática por período

O scheduler executa `rotativo:processar` a cada minuto:

1. Para sessões `ativa` com `renovacao_automatica=true` e vencimento em até 10 minutos, compra **um período completo**.
2. Estende `expira_em` a partir do vencimento atual (não perde minutos).
3. Debita a carteira, incrementa `renovacoes`, soma `valor_total_centavos`, cria evento `renovacao` e notificação `renovacao_sucesso`.
4. Repete até o limite da área, fechamento, área inativa ou saldo insuficiente.
5. Em falha de saldo/limite, pausa a renovação automática e notifica. Em falha externa, mantém ativa e tenta de novo.

Exemplo em área de 5h: sessão de 60 min às 09:00 → renovações em 09:50, 10:50, 11:50 e 12:50 → expiração às 14:00. Em área de 2h: uma renovação e expiração às 11:00.

### Encerrar

`POST /api/sessoes/{id}/encerrar` encerra a sessão, desliga a renovação automática e registra o evento `encerramento`. Não há estorno dos períodos já pagos. Em falha do mock, retorna `502` e a sessão permanece ativa (mas sem renovação automática) para nova tentativa.

## Notificações

| Método | Rota | Descrição |
|---|---|---|
| GET | `/notificacoes` | Lista paginada + `nao_lidas` |
| GET | `/notificacoes?nao_lidas=1` | Somente não lidas |
| PATCH | `/notificacoes/{id}/lida` | Marca uma como lida |
| POST | `/notificacoes/ler-todas` | Marca todas como lidas |

Tipos: `renovacao_sucesso`, `renovacao_falha_saldo`, `renovacao_falha_limite`, `renovacao_falha_externa`, `sessao_a_expirar`, `sessao_expirada`.

## Administração

Exige usuário com `role=admin` (seed `admin@estacionafacil.test` / `password`). Sem isso, retorna `403` com `codigo=NAO_AUTORIZADO`.

| Método | Rota | Descrição |
|---|---|---|
| GET | `/admin/areas` | Todas as áreas (inclusive inativas) |
| POST | `/admin/areas` | Cria área |
| PUT/PATCH | `/admin/areas/{id}` | Atualiza área |
| DELETE | `/admin/areas/{id}` | Remove (bloqueado se houver sessões) |
| GET | `/admin/sessoes` | Sessões com filtros |
| GET | `/admin/transacoes` | Transações com filtros |

Filtros de sessões: `status`, `user_id`, `area_id`, `de`, `ate`, `per_page` (até 200).
Filtros de transações: `tipo` (`recarga`/`debito`), `user_id`, `de`, `ate`, `per_page`.

```http
POST /api/admin/areas
Authorization: Bearer <token-admin>

{
  "codigo": "BH-SAV-010",
  "nome": "Rua Nova",
  "bairro": "Savassi",
  "logradouro": "Rua Nova, 100",
  "latitude": -19.937,
  "longitude": -43.933,
  "vagas_totais": 30,
  "minutos_por_periodo": 60,
  "duracao_maxima_minutos": 120,
  "preco_periodo_centavos": 500,
  "abre_as": "08:00",
  "fecha_as": "18:00",
  "ativo": true
}
```

## Códigos de erro

| HTTP | Código | Quando |
|---|---|---|
| 401 | — | Token ausente/inválido |
| 403 | `NAO_AUTORIZADO` | Rota admin sem perfil admin |
| 404 | — | Recurso inexistente ou de outro usuário |
| 422 | — | Erro de validação (`errors`) |
| 422 | `SALDO_INSUFICIENTE` | Saldo menor que o valor do período |
| 422 | `SESSAO_ATIVA_EXISTENTE` | Veículo já possui sessão ativa |
| 422 | `FORA_DO_HORARIO` | Fora da janela da área ou ultrapassa fechamento |
| 422 | `LIMITE_PERMANENCIA` | Limite de 2h/5h atingido |
| 422 | `AREA_INATIVA` | Área desativada |
| 422 | `SESSAO_NAO_ATIVA` | Renovar/encerrar sessão não ativa |
| 422 | `VEICULO_INATIVO` | Iniciar com veículo inativo |
| 422 | `VEICULO_COM_SESSOES` | Excluir veículo com histórico |
| 422 | `AREA_COM_SESSOES` | Excluir área com histórico |
| 502 | `ROTATIVO_INDISPONIVEL` | Mock/external rotativo indisponível |

## Observações do mock

- `referencia_externa` sempre começa com `MOCK-`.
- `ROTATIVO_MOCK_FALHAR_ATIVACAO`, `..._RENOVACAO` e `..._ENCERRAMENTO` simulam indisponibilidade.
- A ocupação é determinística por hora/área e não representa dados reais da prefeitura.
- Nenhuma chamada HTTP externa é feita pelo backend.
