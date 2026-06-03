# Travel Planner 🌍

**Sistema Profissional de Planeamento de Viagens** — Full-stack com Angular + PHP puro.

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php)](https://php.net)
[![Angular](https://img.shields.io/badge/Angular-18-DD0031?logo=angular)](https://angular.io)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green)](LICENSE)

---

## ✨ Funcionalidades

### 👤 Utilizador
- Registo, Login, JWT + Refresh Tokens
- Autenticação 2FA (TOTP)
- Gestão de Perfil
- CRUD de Viagens com paragens
- Meteorologia atual e previsão 5 dias (OpenWeather)
- Geolocalização e pesquisa de lugares (Mapbox + Foursquare)
- Conversão de moedas em tempo real (ExchangeRate-API)
- Favoritar lugares

### 🔧 Admin Dashboard
- Gestão de utilizadores (bloquear/suspender/ativar)
- Analíticas do sistema (utilizadores, viagens, API calls)
- Logs de auditoria com pesquisa e paginação
- Envio de notificações em massa
- Configuração e limpeza de cache

### 🏗️ Arquitetura
- **Backend**: PHP 7.4+ puro, sem frameworks (Sem Laravel, Sem Composer)
- **Frontend**: Angular 18 standalone, lazy loading, guards
- **Cache**: Sistema de ficheiros com TTL configurável
- **Segurança**: CORS, Rate Limiting, Headers HTTP, JWT, 2FA
- **Base de Dados**: MySQL 8.0 com migrações versionadas

---

## 📦 Estrutura do Projeto

```
travel-planner/
├── backend/
│   ├── public/           # Front controller + .htaccess
│   ├── config/           # Configurações (app, database, services)
│   ├── migrations/       # SQL schema + migration runner
│   ├── src/
│   │   ├── Auth/         # JWT + TOTP implementation
│   │   ├── Controllers/  # API Controllers
│   │   │   └── Admin/    # Admin Controllers
│   │   ├── Core/         # Router, Request, Database, Autoloader
│   │   ├── Middleware/    # CORS, RateLimit, Auth, Admin
│   │   ├── Models/       # User, Travel, AuditLog, etc.
│   │   └── Services/     # API externas + Cache
│   ├── storage/          # Cache + Logs
│   ├── .env.example
│   └── setup.bat
├── frontend/
│   ├── src/
│   │   ├── app/
│   │   │   ├── auth/         # Login, Register, 2FA
│   │   │   ├── dashboard/    # Dashboard principal
│   │   │   ├── travel/       # CRUD Viagens
│   │   │   ├── admin/        # Admin Dashboard
│   │   │   ├── core/         # Services, Guards
│   │   │   ├── shared/       # Models, Components
│   │   │   └── layouts/      # MainLayout, AuthLayout
│   │   └── environments/     # API URL config
│   └── proxy.conf.json
└── README.md
```

---

## 🚀 Quick Start

### Pré-requisitos
- PHP 7.4+ (recomendado PHP 8.x)
- MySQL 8.0+
- Node.js 18+
- Angular CLI 18

### 1. Base de Dados
```bash
cd backend
# Opção 1: Script PHP
php migrations/migrate.php

# Opção 2: MySQL direto
mysql -u root < migrations/001_create_tables.sql
```

### 2. Configuração
```bash
cp .env.example .env
# Editar .env com:
# - DB_PASSWORD
# - JWT_SECRET (64 chars aleatórios)
# - API Keys (OpenWeather, Mapbox, ExchangeRate, Foursquare)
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
ng serve --proxy-config proxy.conf.json
```

Abrir http://localhost:4200

### Credenciais Admin
- **Email:** admin@travelplanner.com
- **Password:** password

---

## 🔌 API Endpoints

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
| POST | `/api/v1/travels` | Criar viagem |
| GET | `/api/v1/travels/{id}` | Detalhes viagem |
| PUT | `/api/v1/travels/{id}` | Atualizar viagem |
| DELETE | `/api/v1/travels/{id}` | Eliminar viagem |
| POST | `/api/v1/travels/{id}/duplicate` | Duplicar viagem |
| POST | `/api/v1/travels/{id}/stops` | Adicionar paragem |
| PUT | `/api/v1/travels/{id}/stops/{stopId}` | Atualizar paragem |
| DELETE | `/api/v1/travels/{id}/stops/{stopId}` | Remover paragem |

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

### Admin
| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/api/v1/admin/users` | Listar utilizadores |
| GET | `/api/v1/admin/users/{id}` | Detalhes utilizador |
| POST | `/api/v1/admin/users/{id}/activate` | Ativar utilizador |
| POST | `/api/v1/admin/users/{id}/block` | Bloquear utilizador |
| POST | `/api/v1/admin/users/{id}/suspend` | Suspender utilizador |
| POST | `/api/v1/admin/users/{id}/reset-password` | Reset password |
| DELETE | `/api/v1/admin/users/{id}` | Eliminar utilizador |
| GET | `/api/v1/admin/analytics/dashboard` | Métricas dashboard |
| GET | `/api/v1/admin/analytics/users` | Crescimento utilizadores |
| GET | `/api/v1/admin/analytics/destinations` | Top destinos |
| GET | `/api/v1/admin/logs` | Logs de auditoria |
| POST | `/api/v1/admin/notifications/send` | Enviar notificação |
| GET | `/api/v1/admin/notifications/history` | Histórico notificações |
| POST | `/api/v1/admin/cache/clear` | Limpar cache |

---

## 🔐 Segurança

- **JWT**: Tokens access (24h) + refresh (7d) com HMAC-SHA256
- **2FA**: TOTP (Time-based One-Time Password) via Google Authenticator
- **Rate Limiting**: 60 requisições/minuto por IP
- **CORS**: Origens configuráveis
- **Headers**: X-Content-Type-Options, X-Frame-Options, X-XSS-Protection
- **Password**: Bcrypt (PASSWORD_DEFAULT)
- **Logs**: Auditoria completa de todas as ações

---

## 🛠️ Serviços Externos

| Serviço | Funcionalidade | Chave Necessária |
|---------|---------------|------------------|
| [OpenWeather](https://openweathermap.org/api) | Meteorologia | ✅ API Key |
| [Mapbox](https://account.mapbox.com) | Geocoding | ✅ Token |
| [ExchangeRate-API](https://www.exchangerate-api.com) | Câmbio | ✅ API Key |
| [Foursquare](https://developer.foursquare.com) | Lugares | ✅ API Key |
| OpenStreetMap (Nominatim) | Geocoding fallback | ❌ Gratuito |

---

## 📊 Performance

- **Cache**: Ficheiros com TTL configurável (5-1440 min)
- **Lazy Loading**: Angular modules carregados sob demanda
- **Paginação**: Todos os endpoints admin paginados
- **Sem Dependências**: Backend PHP puro, sem Composer

---

## 📄 Licença

MIT License — ver [LICENSE](LICENSE) para detalhes.
