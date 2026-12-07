# Ricambio Caffè — Inventario, ventas y taller de máquinas de café

Sistema web para **5E Ricambio Caffè S.A.S.** (Pereira): controla los repuestos importados, calcula costos y precios con la misma fórmula del Excel `PRECIOS IMPORTACIONES.xlsx`, vende con precio según el tipo de cliente y lleva el taller de reparación con la hoja de vida de cada máquina.

El análisis completo (fórmula del Excel, errores encontrados y cómo se corrigieron) está en [docs/ANALISIS.md](docs/ANALISIS.md).

## Módulos

| Módulo | Qué hace |
|---|---|
| **Importaciones** | Factura del proveedor → hoja de costeo línea por línea, con las mismas columnas del Excel (conversión, arancel, IVA, envío, subtotal, ganancia, otros gastos, posible venta, máximo, total). Pegar líneas desde Excel. Al **recibir** entra el stock y se actualizan costo promedio y precios. Exporta a CSV. |
| **Caja** | Libro de ingresos y egresos: cada pago de venta u orden entra solo, cada compra pagada sale sola; los gastos (arriendo, nómina, servicios…) se registran por concepto. **Cierre diario con arqueo**: base, efectivo esperado, contado y diferencia explicada; el día cerrado queda bloqueado y solo el administrador lo reabre. |
| **Compras nacionales** | Compras en pesos a proveedores locales (contado o crédito, IVA 0/5/19 %). Al recibir entra el stock al costo, se recalcula el costo promedio y sale el pago de caja; las de crédito quedan como cuenta por pagar con abonos. Anulación devuelve todo. |
| **Inventario** | 263 referencias de la factura 8724 ya cargadas, con categoría, marca compatible, ubicación y stock mínimo. Kardex de cada movimiento, ajustes con motivo, precio por lista y exportación. |
| **Ventas** | Punto de venta: busca por código o descripción, aplica la lista del cliente, valida el stock, registra pagos parciales (crédito) y anula devolviendo el stock. Remisión imprimible. |
| **Taller** | Máquinas de los clientes, órdenes de servicio con 9 estados, diagnóstico, mano de obra del catálogo de tarifas, repuestos que salen del inventario, abonos, **bitácora** de todo lo hecho, garantía (y reingresos ligados a la orden original) y fecha del próximo mantenimiento preventivo. |
| **Consulta pública** | `/consulta`: el cliente escribe el código impreso en su orden y ve el avance de su máquina, sin iniciar sesión. |
| **Terceros** | Clientes (usuario final, empresa, técnico, distribuidor/proveedor), proveedores nacionales e internacionales y técnicos con comisión. |
| **Reportes** | **Acumulado** (ventas, taller, utilidad bruta, gastos, resultado operativo, caja, cartera y cuentas por pagar, con gráfico por día o mes), **Diario** (todo lo de un día y su cierre) y **Por operaciones** (ventas, órdenes, compras, importaciones, ingresos o egresos). Atajos de periodo y exportación a Excel y PDF. |
| **Exportar** | Cada listado (inventario, ventas, órdenes, clientes, proveedores, máquinas, kardex, costeo) sale a **Excel (.xlsx)** o **PDF** con los filtros en pantalla. Remisiones y órdenes de servicio en PDF. |
| **Fotos** | Foto de cada repuesto (miniatura en el inventario), fotos de la máquina y de cada orden en tres columnas **Antes · Durante · Después** para ver cómo llegó y cómo se entregó. Se optimizan (máx. 1600 px, sin datos GPS) y solo se ven con sesión iniciada. |
| **Respaldos** | Un .zip con **la base de datos y todas las fotos**, con un clic, automática a las 11:00 p. m. (`php artisan schedule:work`), se conservan 30; descarga y restauración (antes de restaurar guarda el estado actual). |
| **Actualizar** | *Sistema → Actualizar ahora* (o `actualizar.bat`): respaldo completo, `git pull`, dependencias, migraciones y compilación. Si algo falla se detiene y deja el respaldo. |
| **Interfaz** | Mismo lenguaje visual de control-mantenimiento: tarjetas de vidrio con desenfoque, desplegables con búsqueda (TomSelect), calendarios (Flatpickr), modo oscuro, buscador global (Ctrl+K), confirmaciones y avisos propios, gráficos (Chart.js). |

### Precios por tipo de cliente

`precio de la lista = precio público × (1 + ajuste)`. Nunca baja del costo + margen mínimo ni supera el precio máximo del producto. A cualquier producto se le puede fijar un precio manual por lista.

| Lista | Ajuste | Margen mínimo |
|---|---|---|
| Usuario final (público) | 0 % | 30 % |
| Cliente frecuente / empresa | −8 % | 25 % |
| Técnico | −15 % | 20 % |
| Distribuidor / proveedor | −25 % | 12 % |

Todos los valores se editan en **Configuración**.

### Roles

- **Administrador:** todo (costos, importaciones, configuración, usuarios, anular ventas).
- **Vendedor:** ventas, clientes, taller y consulta del inventario (sin costos).
- **Técnico:** órdenes (por defecto solo las suyas), máquinas, clientes y consulta del inventario.

## Poner en pruebas

Ver **[docs/GUIA_PRUEBAS.md](docs/GUIA_PRUEBAS.md)**: instalación con `instalar.bat`, arranque con `iniciar.bat`, usuarios de prueba y un recorrido de 30 minutos para verificar cada módulo.

## Demo pública para interesados

Doble clic en **`demo.bat`**. Abre tres ventanas: el servidor (puerto 8020), las tareas programadas y el **túnel de Cloudflare**, donde aparece el enlace `https://….trycloudflare.com` para enviar a los interesados (requiere `cloudflared`: `winget install Cloudflare.cloudflared`; no necesita cuenta).

- Usa **su propia base** (`ricambio_demo` en MySQL) y carpetas (`storage/app/demo`): nunca toca los datos reales.
- El login muestra botones con las cuentas de prueba (Administrador, Vendedor, Técnico).
- Bloqueado en la demo: actualizar desde GitHub, restaurar o borrar respaldos y cambiar correo, contraseña, rol o estado de las cuentas de prueba. Todo lo demás se puede probar, incluidas las fotos (repuestos, máquinas, órdenes, técnicos y la foto de perfil). Sin `APP_DEBUG`.
- La demo usa su propia cookie de sesión, así que se puede tener abierta junto al sistema real en el mismo navegador.
- Los datos se reinician solos a las 3:00 a. m.; a mano: `demo.bat reiniciar`.
- El enlace cambia cada vez que se inicia el túnel y solo funciona mientras este equipo esté encendido con `demo.bat` abierto. Para un enlace fijo se necesita una cuenta de Cloudflare con dominio propio (túnel con nombre) o un hosting.

## Demostración en este equipo y volver al inventario real

| Acción | Doble clic | Comando |
|---|---|---|
| Cargar la demostración (inventario real + ventas, órdenes, clientes y caja de ejemplo) | `cargar-demo.bat` | `php artisan ricambio:datos demo` |
| Terminar y dejar el inventario real limpio (263 referencias de la factura 8724 con el costeo del Excel, sin movimientos) | `restaurar-inventario-real.bat` | `php artisan ricambio:datos real` |

- Antes de cambiar **siempre** se crea un respaldo (`respaldo_…_antes-de-demo.zip` / `…_antes-de-real.zip`). Si había datos que importaban, se recuperan desde **Respaldos → Restaurar**.
- Se conservan: usuarios (contraseña y foto), configuración, márgenes de las listas de precio y fotos de los repuestos.
- Se reemplazan: clientes, proveedores, técnicos, máquinas, ventas, órdenes, importaciones, compras, caja y kardex. Al volver a lo real se quitan las cuentas de la demo (vendedor y técnicos de prueba).
- Si ya trabajó con datos reales y solo quiere mostrar la demo un rato, use el respaldo `antes-de-demo` para volver exactamente a como estaba.
- La demo pública (`demo.bat`) no se ve afectada: usa su propia base.

## Subir a GitHub

Cree un repositorio **vacío y privado** en GitHub (sin README ni .gitignore) y luego, en esta carpeta:

```bash
git remote add origin https://github.com/USUARIO/ricambio-caffe.git
git push -u origin main
```

Quedan subidos todos los commits. El `.env`, las bases `.sqlite`, los respaldos y las fotos no se suben (están en `.gitignore`).

## Instalación local

Requisitos: **PHP 8.4.1 o superior** (con `pdo_mysql`, `gd`, `zip`, `mbstring`; el de ServBay sirve: `C:\ServBay\packages\php\8.4\php.exe`), **MySQL 8** (el de ServBay sirve), Composer y Node 20 o superior.

```bash
composer install
```

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

```bash
php artisan migrate --seed
```

```bash
npm install
```

```bash
npm run build
```

```bash
php artisan serve
```

Para cargar datos de demostración (clientes, un técnico, máquinas, una orden y una venta):

```bash
php artisan db:seed --class=DemoSeeder
```

Usuario inicial: `admin@ricambio.test` con la contraseña definida en `database/seeders/DatabaseSeeder.php`. **Cámbiela al primer ingreso** (Usuarios → Editar).

### Base de datos: MySQL

El sistema usa **MySQL** (bases `ricambio_caffe` y `ricambio_demo`, usuario `ricambio`). Los datos de conexión van en `.env` y `.env.demo` (no se suben a GitHub).

- **Crear el usuario** (una vez, en ServBay → MySQL o en la consola de MySQL como root):
  ```sql
  CREATE USER 'ricambio'@'localhost' IDENTIFIED BY 'una-clave-segura';
  GRANT ALL PRIVILEGES ON ricambio_caffe.* TO 'ricambio'@'localhost';
  GRANT ALL PRIVILEGES ON ricambio_demo.* TO 'ricambio'@'localhost';
  ```
  `php artisan migrate` crea las bases si no existen.
- **Pasar datos de SQLite (o de cualquier respaldo) a MySQL:** `php artisan migrate --force` y luego `php artisan ricambio:restaurar database/database.sqlite`. Compara bien: conserva los id, los saldos y el kardex. Antes guarda un respaldo de lo que haya en MySQL.
- **Respaldos con MySQL:** el .zip trae `database.json` (todas las tablas) y las fotos; se restaura desde *Respaldos* igual que antes. Los respaldos viejos de SQLite también se pueden restaurar en MySQL.
- **Volver a SQLite:** `DB_CONNECTION=sqlite` en `.env` (sin las demás líneas `DB_`), `php artisan migrate` y restaurar un respaldo.
- **Pruebas contra MySQL:** `vendor/bin/phpunit -c phpunit.mysql.xml` (usa la base `ricambio_test`). La clave del usuario `ricambio` se pasa como variable de entorno, sin escribirla en el archivo: en PowerShell `$env:DB_PASSWORD = '...'` antes del comando (también `DB_PORT` y `DB_USERNAME`).

## Pruebas

```bash
php artisan test
```

38 pruebas y más de 4.000 verificaciones: **paridad con las 46 filas del Excel**, las **263 líneas de la factura** una por una, el kardex cuadrado contra el stock de cada producto, el costo total exacto de la importación, ventas y órdenes cuadradas al peso, ningún precio bajo el piso, la carga completa de la factura 8724, el costo promedio ponderado, ventas, anulaciones, el piso de precio para vendedores, el ciclo completo de una orden, garantías, roles, cabeceras de seguridad, respaldos, todas las exportaciones y que todas las pantallas cargan.

## Estructura

- `app/Services/CosteoImportacion.php`: motor de costeo (réplica del Excel, sin base de datos)
- `app/Services/PrecioService.php`: precio por lista
- `app/Services/InventarioService.php`: único punto donde cambia el stock (kardex + costo promedio)
- `app/Services/VentaService.php`, `OrdenServicioService.php`, `ImportacionService.php`: flujos de negocio
- `database/data/factura_8724_nuova_ricambi.json`: la factura 8724 extraída del PDF (263 líneas, cuadra con el total)
