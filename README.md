# Travel Planner

Sistema Profissional de Planeamento de Viagens — Full-stack com Angular 18 + PHP puro.

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php)](https://php.net)
[![Angular](https://img.shields.io/badge/Angular-18-DD0031?logo=angular)](https://angular.io)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green)](LICENSE)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker)]()

---

## Funcionalidades

### Utilizador
- Registo, Login com JWT + Refresh Tokens
- Autenticação 2FA (TOTP) via Google Authenticator
- Gestão de Perfil e alteração de password
- CRUD completo de Viagens com paragens
- Itinerário detalhado dia-a-dia
- Controlo de despesas por categoria
- Galeria de fotos por viagem
- Meteorologia atual e previsão 5 dias (OpenWeather)
- Geolocalização e pesquisa de lugares (OpenStreetMap Nominatim + Overpass API)
- Conversão de moedas em tempo real (ExchangeRate-API)
- Favoritar lugares e promoções

### Admin Dashboard
- Gestão de utilizadores (bloquear/suspender/ativar/eliminar)
- Analytics: crescimetno de utilizadores, top destinos, performance de APIs
- Análise demográfica: género, idade, nacionalidade, país de destino
- Logs de auditoria com pesquisa e paginação
- Envio de notificações em massa
- Configuração do sistema e limpeza de cache

### Arquitetura
- **Backend**: PHP 7.4+ puro, **sem frameworks**, sem Composer
- **Frontend**: Angular 18 standalone, lazy loading, guards
- **Cache**: Sistema de ficheiros com TTL configurável
- **Segurança**: CORS, Rate Limiting, HTTP Headers, JWT, 2FA TOTP, CSRF
- **Base de Dados**: MySQL 8.0 com migrações versionadas
- **Docker**: Ambiente completo dev e prod

---

## Estrutura do Projecto

```
travel-planner/
├── backend/
│   ├── public/           # Front controller + .htaccess
│   ├── config/           # Configurações (app, database, services)
│   ├── migrations/       # SQL schema + migration runner
│   ├── src/
│   │   ├── Auth/         # JWT + TOTP
│   │   ├── Controllers/  # API Controllers
│   │   │   └── Admin/    # Admin Controllers
│   │   ├── Core/         # Router, Request, Database, Autoloader
│   │   ├── Middleware/    # CORS, RateLimit, Auth, Admin
│   │   ├── Models/       # User, Travel, AuditLog, etc
│   │   ├── Security/     # CryptoService, CsrfMiddleware
│   │   └── Services/     # APIs externas + Cache
│   ├── storage/          # Cache + Logs
│   ├── tests/            # Unit tests
│   ├── console           # CLI tool (artisan-like)
│   └── .env.example
├── frontend/
│   ├── src/
│   │   ├── app/
│   │   │   ├── auth/         # Login, Register, 2FA, ForgotPassword
│   │   │   ├── dashboard/    # Dashboard principal
│   │   │   ├── travel/       # CRUD Viagens + Itinerário + Despesas + Fotos
│   │   │   ├── admin/        # Admin Dashboard
│   │   │   ├── core/         # Services, Guards
│   │   │   ├── shared/       # Models
│   │   │   ├── layouts/      # MainLayout, AuthLayout
│   │   │   └── features/     # Profile, Notifications, 404
│   │   └── environments/     # API URL config
│   ├── proxy.conf.json
│   └── proxy.docker.conf.json
├── docker-compose.yml
├── .gitignore
└── .gitattributes
```

---

## Quick Start

### Pré-requisitos
- PHP 7.4+ (recomendado PHP 8.x)
- MySQL 8.0+
- Node.js 18+
- Angular CLI 18

### 1. Base de Dados
```bash
cd backend

# Opção 1: Script PHP (recomendado)
php migrations/migrate.php

# Opção 2: MySQL direto
mysql -u root < migrations/001_create_tables.sql
```

### 2. Configuração
```bash
cp backend/.env.example backend/.env
# Editar backend/.env com:
# - DB_PASSWORD
# - JWT_SECRET (64+ caracteres hex aleatórios)
# - OPENWEATHER_API_KEY
# - EXCHANGE_RATE_API_KEY
```

Gerar JWT secret:
```bash
php console key:generate
```

### 3. Backend
```bash
cd backend
php -S localhost:8000 -t public
```

### 4. Frontend
```bash
cd frontend
npm install --legacy-peer-deps
ng serve
```

### Credenciais Admin
- **Email:** admin@travelplanner.com
- **Password:** password

---

## Docker

### Desenvolvimento
```bash
docker compose up -d
# Backend: http://localhost:8000
# Frontend: http://localhost:4200
# Database: localhost:3306
```

### Produção
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d
```

### Comandos úteis
```bash
docker compose logs -f                    # Ver logs
docker compose exec backend sh            # Shell no backend
docker compose exec db mysql -u root -p   # MySQL shell
```

---

## API Endpoints

Documentação completa em [docs/api.md](docs/api.md).

### Autenticação
| Método | Rota | Descrição |
|--------|------|-----------|
| POST | `/api/v1/register` | Registar utilizador |
| POST | `/api/v1/login` | Login |
| POST | `/api/v1/logout` | Logout |
| POST | `/api/v1/refresh` | Renovar token |
| POST | `/api/v1/change-password` | Alterar password |
| POST | `/api/v1/forgot-password` | Recuperar password |
| POST | `/api/v1/2fa/toggle` | Ativar/Desativar 2FA |
| POST | `/api/v1/2fa/verify` | Verificar código 2FA |

### Viagens
| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/api/v1/travels` | Listar viagens |
| GET | `/api/v1/travels/upcoming` | Próximas viagens |
| GET | `/api/v1/travels/top-destinations` | Top destinos |
| POST | `/api/v1/travels` | Criar viagem |
| GET | `/api/v1/travels/{id}` | Detalhes viagem |
| PUT | `/api/v1/travels/{id}` | Atualizar viagem |
| DELETE | `/api/v1/travels/{id}` | Eliminar viagem |
| POST | `/api/v1/travels/{id}/duplicate` | Duplicar viagem |

### Paragens, Itinerário, Despesas, Fotos
| Método | Rota | Descrição |
|--------|------|-----------|
| POST | `/api/v1/travels/{id}/stops` | Adicionar paragem |
| PUT | `/api/v1/travels/{id}/stops/{stopId}` | Atualizar paragem |
| DELETE | `/api/v1/travels/{id}/stops/{stopId}` | Remover paragem |
| GET | `/api/v1/travels/{id}/itinerary` | Ver itinerário |
| POST | `/api/v1/travels/{id}/itinerary` | Adicionar item |
| PUT | `/api/v1/travels/{id}/itinerary/{itemId}` | Atualizar item |
| DELETE | `/api/v1/travels/{id}/itinerary/{itemId}` | Remover item |
| GET | `/api/v1/travels/{id}/expenses` | Ver despesas |
| POST | `/api/v1/travels/{id}/expenses` | Adicionar despesa |
| PUT | `/api/v1/travels/{id}/expenses/{expenseId}` | Atualizar despesa |
| DELETE | `/api/v1/travels/{id}/expenses/{expenseId}` | Remover despesa |
| GET | `/api/v1/travels/{id}/photos` | Ver fotos |
| POST | `/api/v1/travels/{id}/photos` | Adicionar foto |
| DELETE | `/api/v1/travels/{id}/photos/{photoId}` | Remover foto |

### Serviços Externos
| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/api/v1/weather/current` | Meteorologia atual |
| GET | `/api/v1/weather/forecast` | Previsão 5 dias |
| GET | `/api/v1/geocode` | Geocodificar endereço |
| GET | `/api/v1/reverse-geocode` | Reverse geocoding |
| GET | `/api/v1/places/search` | Pesquisar lugares |
| GET | `/api/v1/places/{id}` | Detalhes lugar |
| GET | `/api/v1/exchange/rates` | Taxas de câmbio |
| GET | `/api/v1/exchange/convert` | Converter moeda |
| POST | `/api/v1/favorites` | Toggle favorito |
| GET | `/api/v1/favorites` | Listar favoritos |
| GET | `/api/v1/promotions` | Promoções do utilizador |

### Admin
| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/api/v1/admin/users` | Listar utilizadores |
| POST | `/api/v1/admin/users` | Criar utilizador |
| GET | `/api/v1/admin/users/{id}` | Detalhes utilizador |
| GET | `/api/v1/admin/users/{id}/stats` | Estatísticas utilizador |
| POST | `/api/v1/admin/users/{id}/activate` | Ativar utilizador |
| POST | `/api/v1/admin/users/{id}/block` | Bloquear utilizador |
| POST | `/api/v1/admin/users/{id}/suspend` | Suspender utilizador |
| POST | `/api/v1/admin/users/{id}/reset-password` | Reset password |
| DELETE | `/api/v1/admin/users/{id}` | Eliminar utilizador |
| GET | `/api/v1/admin/analytics/dashboard` | Métricas dashboard |
| GET | `/api/v1/admin/analytics/users` | Crescimento utilizadores |
| GET | `/api/v1/admin/analytics/destinations` | Top destinos |
| GET | `/api/v1/admin/analytics/destination` | Análise por destino |
| GET | `/api/v1/admin/analytics/country-deep-dive` | Deep dive país |
| GET | `/api/v1/admin/analytics/api` | Performance APIs |
| GET | `/api/v1/admin/analytics/demographics` | Demografia |
| GET | `/api/v1/admin/logs` | Logs de auditoria |
| GET | `/api/v1/admin/logs/{id}` | Detalhe do log |
| POST | `/api/v1/admin/notifications/send` | Enviar notificação |
| GET | `/api/v1/admin/notifications/history` | Histórico notificações |
| GET | `/api/v1/admin/config` | Ver configurações |
| PUT | `/api/v1/admin/config` | Atualizar configurações |
| POST | `/api/v1/admin/cache/clear` | Limpar cache |

---

## Segurança

- **JWT**: HMAC-SHA256, tokens access (24h) + refresh (7d)
- **2FA**: TOTP (Time-based One-Time Password) via Google Authenticator
- **Rate Limiting**: 60 requisições/minuto por IP
- **CORS**: Origens configuráveis
- **Headers**: CSP, HSTS (prod), X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy
- **CSRF**: Token-based proteção para mutações
- **Password**: Bcrypt (`PASSWORD_DEFAULT`)
- **Auditoria**: Logs completos de todas as ações
- **Cache**: Ficheiros com TTL configurável (5-1440 min)

---

## Serviços Externos

| Serviço | Funcionalidade | Chave Necessária |
|---------|---------------|------------------|
| [OpenWeather](https://openweathermap.org/api) | Meteorologia | API Key |
| [ExchangeRate-API](https://www.exchangerate-api.com) | Câmbio | API Key |
| [OpenStreetMap (Nominatim)](https://nominatim.openstreetmap.org) | Geocoding | Gratuito |
| [Overpass API](https://overpass-api.de) | Pesquisa de lugares | Gratuito |

---

## CLI (Console)

```bash
php console                # Listar comandos
php console migrate        # Executar migrações
php console seed           # Popular base de dados
php console key:generate   # Gerar JWT secret
php console cache:clear    # Limpar cache
php console route:list     # Listar rotas
php console test           # Executar testes
php console make:controller Nome  # Criar controller
php console make:model Nome       # Criar model
php console make:migration Nome   # Criar migração
```

## Makefile

```bash
make dev           # Iniciar backend + frontend
make prod          # Build produção
make migrate       # Executar migrações
make seed          # Popular dados
make test          # Executar testes
make lint          # Verificar sintaxe PHP
make clean         # Limpar temporários
make docker-up     # Iniciar Docker
make docker-down   # Parar Docker
```

---

## Performance

- **Cache**: Ficheiros com TTL configurável (5-1440 min)
- **Lazy Loading**: Todos os módulos Angular carregados sob demanda
- **Paginação**: Todos os endpoints admin paginados
- **Sem Dependências**: Backend PHP puro, zero dependências externas
- **CSP com Nonce**: Proteção contra XSS com Content-Security-Policy

---

## Licença

MIT License
