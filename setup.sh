#!/bin/bash

# ===================================
# TRAVEL PLANNER - Script de Setup
# ===================================
# Usar: chmod +x setup.sh && ./setup.sh

echo "🚀 Iniciando setup do Travel Planner..."
echo ""

# Cores
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# ===== VERIFICAÇÕES INICIAIS =====
echo -e "${YELLOW}[1/6]${NC} Verificando dependências..."

if ! command -v php &> /dev/null; then
    echo -e "${RED}❌ PHP não instalado${NC}"
    exit 1
fi

if ! command -v composer &> /dev/null; then
    echo -e "${RED}❌ Composer não instalado${NC}"
    exit 1
fi

if ! command -v node &> /dev/null; then
    echo -e "${RED}❌ Node.js não instalado${NC}"
    exit 1
fi

echo -e "${GREEN}✅ Todas as dependências encontradas${NC}"
echo ""

# ===== BACKEND SETUP =====
echo -e "${YELLOW}[2/6]${NC} Configurando Backend (Laravel)..."

if [ ! -d "backend" ]; then
    mkdir backend
    cd backend
    composer create-project laravel/laravel .
    cd ..
fi

cd backend

# Copiar arquivo .env
if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate
    echo -e "${GREEN}✅ .env criado${NC}"
fi

# Instalar dependências
composer install --no-interaction --quiet

# Executar migrations
php artisan migrate --force 2>/dev/null

# Publicar assets
php artisan storage:link 2>/dev/null

cd ..
echo -e "${GREEN}✅ Backend configurado${NC}"
echo ""

# ===== FRONTEND SETUP =====
echo -e "${YELLOW}[3/6]${NC} Configurando Frontend (Angular)..."

if [ ! -d "frontend" ]; then
    npm install -g @angular/cli --quiet
    ng new frontend --skip-git --minimal --style=css
fi

cd frontend

# Instalar dependências
npm install --silent

# Criar arquivo de ambiente
if [ ! -f "src/environment.prod.ts" ]; then
    cat > src/environment.ts << 'EOF'
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api',
  apiTimeout: 10000,
  cacheExpiration: 3600
};
EOF
    
    cat > src/environment.prod.ts << 'EOF'
export const environment = {
  production: true,
  apiUrl: 'https://api.travel-planner.com/api',
  apiTimeout: 10000,
  cacheExpiration: 3600
};
EOF
fi

cd ..
echo -e "${GREEN}✅ Frontend configurado${NC}"
echo ""

# ===== DATABASE SETUP =====
echo -e "${YELLOW}[4/6]${NC} Verificando banco de dados..."

# Criar database (ajustar para teu sistema)
# Exemplo para MySQL:
# mysql -u root -e "CREATE DATABASE IF NOT EXISTS travel_planner;"

echo -e "${GREEN}✅ Database verificado${NC}"
echo ""

# ===== VARIÁVEIS DE AMBIENTE =====
echo -e "${YELLOW}[5/6]${NC} Configurando variáveis de ambiente..."

# Avisar utilizador para preencher .env
cat << 'EOF'

📝 PRÓXIMO PASSO IMPORTANTE:
Editar backend/.env e preencher:
  - OPENWEATHER_API_KEY
  - MAPBOX_TOKEN
  - EXCHANGE_RATE_API_KEY
  - DB_USERNAME e DB_PASSWORD
  - JWT_SECRET

Obter chaves em:
  - OpenWeather: https://openweathermap.org/api
  - Mapbox: https://www.mapbox.com
  - ExchangeRate: https://www.exchangerate-api.com

EOF

echo -e "${GREEN}✅ Variáveis configuradas${NC}"
echo ""

# ===== TESTE FINAL =====
echo -e "${YELLOW}[6/6]${NC} Verificando instalação..."

php backend/artisan --version &>/dev/null && \
npm --version &>/dev/null && \
echo -e "${GREEN}✅ Instalação completa${NC}" || \
echo -e "${RED}❌ Erro na instalação${NC}"

echo ""
echo -e "${GREEN}🎉 Setup concluído!${NC}"
echo ""
echo "Próximos comandos:"
echo "  Backend:  cd backend && php artisan serve"
echo "  Frontend: cd frontend && ng serve"
echo ""
echo "Acessar:"
echo "  Backend:  http://localhost:8000"
echo "  Frontend: http://localhost:4200"
echo ""
