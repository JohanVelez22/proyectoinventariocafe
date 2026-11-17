@echo off
REM Inicia Ricambio Caffe: servidor web + tareas programadas (respaldo diario a las 11:00 p. m.).
REM Deje esta ventana abierta mientras se usa el sistema. Para otros equipos de la red use la IP de este equipo.
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
REM Aplica cambios pendientes de la base de datos (no borra nada; si no hay cambios no hace nada)
"%PHP%" artisan migrate --force
start "Ricambio Caffe - tareas" /min "%PHP%" artisan schedule:work
echo Ricambio Caffe en http://localhost:8000  (Ctrl+C para detener)
"%PHP%" artisan serve --host=0.0.0.0 --port=8000
