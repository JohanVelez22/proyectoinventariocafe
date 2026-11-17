# Ricambio Caffè — Inventario, ventas y taller de máquinas de café

Sistema web para **5E Ricambio Caffè S.A.S.** (Pereira): controla los repuestos importados, calcula costos y precios con la misma fórmula del Excel `PRECIOS IMPORTACIONES.xlsx`, vende con precio según el tipo de cliente y lleva el taller de reparación con la hoja de vida de cada máquina.

El análisis completo (fórmula del Excel, errores encontrados y cómo se corrigieron) está en [docs/ANALISIS.md](docs/ANALISIS.md).

## Módulos

| Módulo | Qué hace |
|---|---|
| **Importaciones** | Factura del proveedor → hoja de costeo línea por línea, con las mismas columnas del Excel (conversión, arancel, IVA, envío, subtotal, ganancia, otros gastos, posible venta, máximo, total). Pegar líneas desde Excel. Al **recibir** entra el stock y se actualizan costo promedio y precios. Exporta a CSV. |
| **Inventario** | 263 referencias de la factura 8724 ya cargadas, con categoría, marca compatible, ubicación y stock mínimo. Kardex de cada movimiento, ajustes con motivo, precio por lista y exportación. |
| **Ventas** | Punto de venta: busca por código o descripción, aplica la lista del cliente, valida el stock, registra pagos parciales (crédito) y anula devolviendo el stock. Remisión imprimible. |
| **Taller** | Máquinas de los clientes, órdenes de servicio con 9 estados, diagnóstico, mano de obra del catálogo de tarifas, repuestos que salen del inventario, abonos, **bitácora** de todo lo hecho, garantía (y reingresos ligados a la orden original) y fecha del próximo mantenimiento preventivo. |
| **Consulta pública** | `/consulta`: el cliente escribe el código impreso en su orden y ve el avance de su máquina, sin iniciar sesión. |
| **Terceros** | Clientes (usuario final, empresa, técnico, distribuidor/proveedor), proveedores nacionales e internacionales y técnicos con comisión. |
| **Reportes** | Ventas y utilidad por tipo de cliente, taller entregado, comisiones de técnicos, repuestos con más movimiento e inventario valorizado por categoría. |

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

## Instalación local

Requisitos: PHP 8.3 o superior (con `pdo_sqlite`), Composer y Node 20 o superior.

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

Para usar MySQL en producción, cambie `DB_CONNECTION=mysql` y los datos de conexión en `.env`.

## Pruebas

```bash
php artisan test
```

19 pruebas, entre ellas la **paridad con el Excel celda por celda** (hoja 3 fila 2: 8.628,09584; hoja 1 fila 5: 5.030.797,728), la carga completa de la factura 8724, el costo promedio ponderado, ventas, anulaciones, el ciclo completo de una orden, garantías, roles y que todas las pantallas cargan.

## Estructura

- `app/Services/CosteoImportacion.php`: motor de costeo (réplica del Excel, sin base de datos)
- `app/Services/PrecioService.php`: precio por lista
- `app/Services/InventarioService.php`: único punto donde cambia el stock (kardex + costo promedio)
- `app/Services/VentaService.php`, `OrdenServicioService.php`, `ImportacionService.php`: flujos de negocio
- `database/data/factura_8724_nuova_ricambi.json`: la factura 8724 extraída del PDF (263 líneas, cuadra con el total)
