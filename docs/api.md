# API Documentation

Travel Planner API v1 — Base URL: `http://localhost:8000/api/v1`

---

## Índice

1. [Autenticação](#1-autenticação)
2. [Utilizador / Perfil](#2-utilizador--perfil)
3. [2FA](#3-2fa)
4. [Viagens](#4-viagens)
5. [Paragens](#5-paragens)
6. [Itinerário](#6-itinerário)
7. [Despesas](#7-despesas)
8. [Fotos](#8-fotos)
9. [Meteorologia](#9-meteorologia)
10. [Geocoding](#10-geocoding)
11. [Lugares (POI)](#11-lugares-poi)
12. [Câmbio](#12-câmbio)
13. [Favoritos](#13-favoritos)
14. [Promoções](#14-promoções)
15. [Admin — Utilizadores](#15-admin--utilizadores)
16. [Admin — Analytics](#16-admin--analytics)
17. [Admin — Logs](#17-admin--logs)
18. [Admin — Notificações](#18-admin--notificações)
19. [Admin — Configuração](#19-admin--configuração)
20. [Notificações SSE](#20-notificações-sse)
21. [CSRF Token](#21-csrf-token)

---

## Formato Comum

### Resposta de Sucesso
```json
{
  "success": true,
  "data": { ... }
}
```

### Resposta de Erro
```json
{
  "success": false,
  "error": "Mensagem de erro"
}
```

### Resposta Paginada
```json
{
  "success": true,
  "data": [ ... ],
  "total": 100,
  "page": 1,
  "pages": 5
}
```

### Autenticação
Todas as rotas protegidas requerem header:
```
Authorization: Bearer <access_token>
```

---

## 1. Autenticação

### POST `/register`

Registar novo utilizador.

**Body:**
```json
{
  "name": "Maria Silva",
  "email": "maria@email.com",
  "password": "segura123",
  "password_confirmation": "segura123",
  "nationality": "PT"
}
```

**Response (201):**
```json
{
  "success": true,
  "data": {
    "user": { "id": 1, "name": "Maria Silva", "email": "maria@email.com", "nationality": "PT" },
    "tokens": {
      "access_token": "eyJ...",
      "refresh_token": "eyJ...",
      "expires_in": 86400
    }
  }
}
```

---

### POST `/login`

Autenticar utilizador.

**Body:**
```json
{
  "email": "maria@email.com",
  "password": "segura123"
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user": { "id": 1, "name": "Maria Silva", "email": "maria@email.com", "role": "user", "two_factor_enabled": false },
    "tokens": {
      "access_token": "eyJ...",
      "refresh_token": "eyJ...",
      "expires_in": 86400
    }
  }
}
```

**Erro (401):**
```json
{ "success": false, "error": "Credenciais inválidas" }
```

---

### POST `/logout`

Terminar sessão (invalida token).

**Headers:** `Authorization: Bearer <token>`  
**Response (200):** `{ "success": true }`

---

### POST `/refresh`

Renovar token com refresh token.

**Body:**
```json
{
  "refresh_token": "eyJ..."
}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ...",
    "refresh_token": "eyJ...",
    "expires_in": 86400
  }
}
```

---

### POST `/forgot-password`

Solicitar recuperação de password.

**Body:**
```json
{
  "email": "maria@email.com"
}
```

**Response (200):** `{ "success": true, "message": "Email enviado" }`

---

## 2. Utilizador / Perfil

### GET `/me`

Obter dados do utilizador autenticado.

**Response:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1, "name": "Maria Silva", "email": "maria@email.com",
      "nationality": "PT", "birth_date": null, "gender": null,
      "role": "user", "status": "active", "two_factor_enabled": false,
      "created_at": "2026-01-01 00:00:00"
    }
  }
}
```

### PUT `/me`

Atualizar perfil.

**Body:**
```json
{
  "name": "Maria Souza",
  "nationality": "BR",
  "birth_date": "1990-05-15",
  "gender": "female"
}
```

### POST `/change-password`

**Body:**
```json
{
  "current_password": "antiga123",
  "new_password": "nova456",
  "new_password_confirmation": "nova456"
}
```

---

## 3. 2FA

### POST `/2fa/toggle`

Ativar/desativar autenticação 2FA.

**Response (quando ativar):**
```json
{
  "success": true,
  "data": {
    "secret": "JBSWY3DPEHPK3PXP",
    "otpauth_url": "otpauth://totp/TravelPlanner:maria@email.com?secret=...&issuer=TravelPlanner"
  }
}
```

### POST `/2fa/verify`

Verificar código 2FA após login (quando 2FA está ativo).

**Body:**
```json
{ "code": "123456" }
```

**Response:**
```json
{
  "success": true,
  "data": {
    "tokens": {
      "access_token": "eyJ...",
      "refresh_token": "eyJ...",
      "expires_in": 86400
    }
  }
}
```

---

## 4. Viagens

### GET `/travels`

Listar viagens do utilizador autenticado.

**Query params:** `?status=planned&search=Paris&sort=start_date&order=desc`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1, "user_id": 1,
      "destination": "Paris, França",
      "country": "França",
      "start_date": "2026-07-01", "end_date": "2026-07-10",
      "reason": "lazer", "companion": "casal",
      "rating": null, "status": "planned",
      "stops": [ ... ],
      "created_at": "2026-06-01T10:00:00Z"
    }
  ]
}
```

### GET `/travels/upcoming`

Próximas viagens (start_date >= hoje, ordenadas por data).

### GET `/travels/top-destinations`

Top destinos do utilizador.

### POST `/travels`

Criar nova viagem.

**Body:**
```json
{
  "destination": "Paris, França",
  "country": "França",
  "start_date": "2026-07-01",
  "end_date": "2026-07-10",
  "reason": "lazer",
  "companion": "casal"
}
```

### GET `/travels/{id}`

Detalhes completos da viagem (inclui paragens, itinerário, despesas, fotos).

### PUT `/travels/{id}`

Atualizar viagem.

### DELETE `/travels/{id}`

Eliminar viagem e todos os dados associados (CASCADE).

### POST `/travels/{id}/duplicate`

Duplicar viagem (copia destino, datas, paragens, itinerário).

---

## 5. Paragens

### POST `/travels/{travel_id}/stops`

**Body:**
```json
{
  "name": "Torre Eiffel",
  "latitude": 48.8584,
  "longitude": 2.2945,
  "stop_order": 1,
  "notes": "Visitar ao pôr do sol"
}
```

### PUT `/travels/{travel_id}/stops/{stop_id}`

### DELETE `/travels/{travel_id}/stops/{stop_id}`

---

## 6. Itinerário

### GET `/travels/{travel_id}/itinerary`

Listar itens do itinerário.

### POST `/travels/{travel_id}/itinerary`

**Body:**
```json
{
  "day": 1,
  "time": "09:00",
  "title": "Café da manhã",
  "description": "Café na Champs-Élysées",
  "location": "Paris, França",
  "category": "alimentacao",
  "price": 15.50
}
```

### PUT `/travels/{travel_id}/itinerary/{item_id}`

### DELETE `/travels/{travel_id}/itinerary/{item_id}`

---

## 7. Despesas

### GET `/travels/{travel_id}/expenses`

**Response:**
```json
{
  "success": true,
  "data": {
    "expenses": [ ... ],
    "summary": {
      "total": 1250.00,
      "categories": {
        "hospedagem": 800.00,
        "alimentacao": 300.00,
        "transporte": 150.00
      }
    }
  }
}
```

### POST `/travels/{travel_id}/expenses`

**Body:**
```json
{
  "category": "hospedagem",
  "amount": 800.00,
  "currency": "EUR",
  "description": "Hotel 4 noites",
  "date": "2026-07-01"
}
```

### PUT `/travels/{travel_id}/expenses/{expense_id}`

### DELETE `/travels/{travel_id}/expenses/{expense_id}`

---

## 8. Fotos

### GET `/travels/{travel_id}/photos`

### POST `/travels/{travel_id}/photos`

**Body (multipart/form-data):**
| Campo | Tipo | Descrição |
|-------|------|-----------|
| photo | File | Imagem (JPEG/PNG) |
| caption | string | Legenda opcional |

### DELETE `/travels/{travel_id}/photos/{photo_id}`

---

## 9. Meteorologia

### GET `/weather/current`

**Query params:** `?city=Paris&country=FR`

**Response:**
```json
{
  "success": true,
  "data": {
    "temperature": 22.5,
    "feels_like": 21.0,
    "humidity": 65,
    "pressure": 1013,
    "description": "Céu limpo",
    "icon": "01d",
    "wind_speed": 3.6,
    "country": "FR",
    "sunrise": 1688000000,
    "sunset": 1688050000
  }
}
```

### GET `/weather/forecast`

Previsão 5 dias com intervalos de 3 horas.

**Query params:** `?city=Paris&country=FR`

---

## 10. Geocoding

### GET `/geocode`

Converter endereço em coordenadas.

**Query params:** `?destination=Paris, França`

**Response:**
```json
{
  "success": true,
  "data": {
    "latitude": 48.8566,
    "longitude": 2.3522,
    "display_name": "Paris, Île-de-France, France"
  }
}
```

### GET `/reverse-geocode`

Converter coordenadas em endereço.

**Query params:** `?lat=48.8566&lng=2.3522`

---

## 11. Lugares (POI)

### GET `/places/search`

Pesquisar pontos de interesse.

**Query params:** `?query=restaurantes&near=Paris&limit=10`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": "node/12345",
      "name": "Le Petit Bistro",
      "latitude": 48.854,
      "longitude": 2.347,
      "category": "restaurant",
      "address": "Rue de Rivoli, Paris"
    }
  ]
}
```

### GET `/places/{id}`

Detalhes de um lugar específico.

**Path params:** `id` — Formato `node/12345` ou `way/67890`

---

## 12. Câmbio

### GET `/exchange/rates`

Taxas de câmbio atuais.

**Query params:** `?base=EUR`

### GET `/exchange/convert`

Converter moeda.

**Query params:** `?from=EUR&to=AOA&amount=100`

**Response:**
```json
{
  "success": true,
  "data": {
    "from": "EUR",
    "to": "AOA",
    "amount": 100,
    "result": 89250.00,
    "rate": 892.50
  }
}
```

---

## 13. Favoritos

### POST `/favorites`

Toggle favorito (adiciona/remove).

**Body:**
```json
{
  "place_id": "node/12345",
  "name": "Le Petit Bistro",
  "latitude": 48.854,
  "longitude": 2.347
}
```

### GET `/favorites`

Listar favoritos do utilizador.

---

## 14. Promoções

### GET `/promotions`

Listar promoções disponíveis para o utilizador.

---

## 15. Admin — Utilizadores

**Todas as rotas admin requerem:** role `admin` ou `super_admin`

### GET `/admin/users`

Listar utilizadores (paginado).

**Query params:** `?page=1&limit=20&search=maria&status=active&role=admin`

### POST `/admin/users`

Criar utilizador manualmente.

**Body:**
```json
{
  "name": "Novo User",
  "email": "user@email.com",
  "password": "temp123",
  "role": "user",
  "status": "active"
}
```

### GET `/admin/users/{id}`

Detalhes do utilizador.

### GET `/admin/users/{id}/stats`

Estatísticas: total viagens, última sessão, etc.

### POST `/admin/users/{id}/activate`

Ativar utilizador.

### POST `/admin/users/{id}/block`

Bloquear utilizador.

### POST `/admin/users/{id}/suspend`

Suspender utilizador temporariamente.

**Body:**
```json
{
  "reason": "Violação dos termos",
  "days": 7
}
```

### POST `/admin/users/{id}/reset-password`

Resetar password. Envia email com nova password temporária.

### DELETE `/admin/users/{id}`

Eliminar utilizador permanentemente.

---

## 16. Admin — Analytics

### GET `/admin/analytics/dashboard`

**Query params:** `?period=30`

**Response:**
```json
{
  "success": true,
  "data": {
    "totalUsers": 150,
    "activeUsers": 120,
    "newUsersThisPeriod": 15,
    "totalTrips": 300,
    "tripsThisPeriod": 45,
    "apiCallsThisPeriod": 12500,
    "errorRate": 1.2,
    "systemUptime": 99.9
  }
}
```

### GET `/admin/analytics/users`

Crescimento de utilizadores.

**Query params:** `?days=30`

### GET `/admin/analytics/destinations`

Top 10 destinos mais visitados.

### GET `/admin/analytics/destination`

Análise detalhada de um destino.

**Query params:** `?destination=Paris`

### GET `/admin/analytics/country-deep-dive`

Análise por país.

**Query params:** `?country=França`

### GET `/admin/analytics/api`

Performance das APIs externas.

### GET `/admin/analytics/demographics`

Análise demográfica (género, idade, nacionalidade).

---

## 17. Admin — Logs

### GET `/admin/logs`

Listar logs de auditoria.

**Query params:** `?page=1&limit=50&user_id=1&action=LOGIN&model_type=User&start_date=2026-01-01&end_date=2026-06-30`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1, "user_name": "Maria Silva",
      "action": "LOGIN",
      "model_type": "User", "model_id": 1,
      "changes": null,
      "ip_address": "192.168.1.1",
      "user_agent": "Mozilla/5.0...",
      "created_at": "2026-06-01T10:00:00Z"
    }
  ],
  "total": 1000,
  "page": 1,
  "pages": 20
}
```

### GET `/admin/logs/{id}`

Detalhe de um log específico.

---

## 18. Admin — Notificações

### POST `/admin/notifications/send`

Enviar notificação.

**Body:**
```json
{
  "recipient_type": "all",
  "type": "email",
  "subject": "Manutenção programada",
  "message": "O sistema estará indisponível das 02:00 às 04:00."
}
```

**recipient_type options:** `user`, `all`, `role`  
**type options:** `email`, `sms`, `push`

### GET `/admin/notifications/history`

Histórico de notificações enviadas.

**Query params:** `?page=1&status=sent`

---

## 19. Admin — Configuração

### GET `/admin/config`

Obter configurações do sistema.

### PUT `/admin/config`

Atualizar configurações.

**Body:**
```json
{
  "app_name": "Travel Planner",
  "rate_limit_requests": 100,
  "maintenance_mode": false
}
```

### POST `/admin/cache/clear`

Limpar cache do sistema.

---

## 20. Notificações SSE

### GET `/notifications/stream`

Server-Sent Events para notificações em tempo real.

**Query params:** `?token=<access_token>`

**Response format:** SSE stream
```
event: notification
data: {"id":1,"title":"Nova mensagem","message":"Olá!"}

event: ping
data: {}
```

---

## 21. CSRF Token

### GET `/csrf-token`

Obter token CSRF para formulários.

**Response:**
```json
{
  "success": true,
  "csrf_token": "t1a2s3d4f5..."
}
```
