@echo off
REM Actualiza Ricambio Caffe desde GitHub (respaldo completo primero).
REM Doble clic sobre este archivo, o ejecutelo desde una terminal en esta carpeta.
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" artisan sistema:actualizar
echo.
pause
