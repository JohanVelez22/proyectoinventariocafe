@echo off
REM Restaura el INVENTARIO REAL: 263 referencias de la factura 8724 con el costeo del Excel, sin movimientos de ejemplo.
REM Antes hace un respaldo completo. Se conservan usuarios, configuracion, margenes de las listas y fotos de los repuestos.
REM Se borran clientes, tecnicos, maquinas, ventas, ordenes, compras y caja de la demostracion.
cd /d "%~dp0"
set PHP=C:\ServBay\packages\php\8.4\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" artisan ricambio:datos real
pause
