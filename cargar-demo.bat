@echo off
REM Carga la DEMOSTRACION en este equipo: inventario real (factura 8724 + Excel) con ventas, ordenes, clientes y caja de ejemplo.
REM Antes hace un respaldo completo. Se conservan usuarios, configuracion, margenes de las listas y fotos de los repuestos.
REM Cuando termine la presentacion ejecute restaurar-inventario-real.bat
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" artisan ricambio:datos demo
pause
