@echo off
REM ============================================================================
REM  Ricambio Caffe - DEMO publica para que los interesados la prueben.
REM  * Usa su propia base de datos (database\demo.sqlite): no toca los datos reales.
REM  * Abre un tunel de Cloudflare: en la ventana "Tunel" aparece el enlace
REM    https://....trycloudflare.com para compartir. Cambia cada vez que se inicia.
REM  * Los datos de prueba se reinician cada noche a las 3:00 a. m.
REM  Para reiniciarla a mano:  demo.bat reiniciar
REM ============================================================================
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
set APP_ENV=demo
set PUERTO=8020

if not exist ".env.demo" (
    copy /y ".env.demo.example" ".env.demo" >nul
    "%PHP%" artisan key:generate --env=demo --force
)
if not exist "database\demo.sqlite" set REINICIAR=1
if /i "%1"=="reiniciar" set REINICIAR=1
if defined REINICIAR "%PHP%" artisan ricambio:reiniciar-demo --env=demo
"%PHP%" artisan migrate --env=demo --force

where cloudflared >nul 2>nul
if errorlevel 1 (
    echo No se encontro cloudflared. Instalelo con:  winget install Cloudflare.cloudflared
    pause
    exit /b 1
)

start "Ricambio demo - tareas" /min "%PHP%" artisan schedule:work --env=demo
start "Ricambio demo - Tunel (copie el enlace https://...trycloudflare.com)" cmd /k cloudflared tunnel --no-autoupdate --url http://localhost:%PUERTO%
echo.
echo  Demo local en http://localhost:%PUERTO%
echo  El enlace publico aparece en la ventana "Tunel" (https://....trycloudflare.com).
echo  Cierre esta ventana para detener la demo.
echo.
"%PHP%" artisan serve --env=demo --host=127.0.0.1 --port=%PUERTO%
