@echo off
REM Instalación de Ricambio Caffe en un equipo Windows con ServBay (PHP 8.4) y Node.
REM Uso: doble clic. Pregunta si cargar datos de demostración.
setlocal
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
where composer >nul 2>nul && (set COMPOSER=composer) || (set COMPOSER="%PHP%" "%USERPROFILE%\.config\herd-lite\bin\composer.phar")

echo [1/6] Dependencias de PHP...
call %COMPOSER% install --no-interaction --prefer-dist --optimize-autoloader || goto error
echo [2/6] Archivo de configuracion...
if not exist .env copy .env.example .env >nul
"%PHP%" artisan key:generate --force || goto error
echo [3/6] Base de datos...
REM Con SQLite se crea el archivo; con MySQL "migrate" crea la base si no existe (revise DB_ en .env)
findstr /b /c:"DB_CONNECTION=sqlite" .env >nul && if not exist database\database.sqlite type nul > database\database.sqlite
"%PHP%" artisan migrate --seed --force || goto error
set /p DEMO=Cargar datos de demostracion (s/n)?
if /i "%DEMO%"=="s" "%PHP%" artisan db:seed --class=DemoSeeder --force
echo [4/6] Interfaz...
call npm ci --no-audit --no-fund || goto error
call npm run build || goto error
echo [5/6] Optimizando...
"%PHP%" artisan optimize
echo [6/6] Primer respaldo...
"%PHP%" artisan respaldos:crear
echo.
echo Listo. Ejecute iniciar.bat y abra http://localhost:8000
echo Usuario: admin@ricambio.test (cambie la contrasena al primer ingreso)
pause
exit /b 0
:error
echo.
echo *** La instalacion se detuvo por un error. Revise el mensaje de arriba. ***
pause
exit /b 1
