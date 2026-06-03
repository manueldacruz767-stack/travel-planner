@echo off
title Travel Planner - Setup
echo ========================================
echo   Travel Planning System - Setup
echo ========================================
echo.

:: Check PHP
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERRO] PHP nao encontrado no PATH.
    echo        Instale PHP 7.4+ ou adicione ao PATH.
    echo        Ex: C:\xampp\php
    pause
    exit /b 1
)

php --version | findstr /i "PHP 7\.[4-9]\|PHP 8\."
if %errorlevel% neq 0 (
    echo [AVISO] Recomendado PHP 7.4 ou superior.
    echo         Versao atual:
    php --version
)

echo [OK] PHP encontrado

:: Copy .env if not exists
if not exist ".env" (
    copy .env.example .env >nul
    echo [OK] Ficheiro .env criado a partir de .env.example
) else (
    echo [OK] Ficheiro .env ja existe
)

:: Create storage directories
if not exist "storage\cache" mkdir storage\cache >nul
if not exist "storage\logs" mkdir storage\logs >nul
echo [OK] Diretorias de storage criadas

:: Create database
echo.
echo ========================================
echo   Base de Dados MySQL
echo ========================================
echo.
echo A configuracao atual:
echo   Host: 127.0.0.1
echo   Porta: 3306
echo   DB:   travel_planner
echo.
echo Certifique-se que o MySQL esta ativo no XAMPP.
echo.

set /p CREATE_DB="Criar base de dados agora? (S/N): "
if /i "%CREATE_DB%"=="S" (
    php migrations\migrate.php
    if %errorlevel% neq 0 (
        echo [ERRO] Falha na migracao. Verifique as credenciais no .env
        pause
        exit /b 1
    )
    echo [OK] Base de dados criada e migracoes executadas
)

echo.
echo ========================================
echo   Setup Completo!
echo ========================================
echo.
echo Para iniciar o servidor:
echo   php -S localhost:8000 -t public
echo.
echo URL: http://localhost:8000/api/v1
echo.
echo Admin padrao:
echo   Email: admin@travelplanner.com
echo   Pass:  admin123
echo.
echo API Keys necessarias (edite .env):
echo   OPENWEATHER_API_KEY  - https://openweathermap.org/api
echo   MAPBOX_TOKEN         - https://account.mapbox.com
echo   EXCHANGE_RATE_API_KEY - https://www.exchangerate-api.com
echo   FOURSQUARE_API_KEY   - https://developer.foursquare.com
echo.

pause
