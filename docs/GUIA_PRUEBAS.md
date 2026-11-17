# Guía para poner Ricambio Caffè en pruebas

## 1. Instalar

1. Requisitos en el equipo: **ServBay** (trae PHP 8.4.27), **Node 20+** y **Git**.
2. Doble clic en `instalar.bat`. Responda **s** para cargar los datos de demostración (6 semanas de operación simulada).
3. Doble clic en `iniciar.bat` y abra <http://localhost:8000>. Desde otro equipo o celular de la misma red: `http://IP-DEL-EQUIPO:8000`.

## 2. Usuarios de prueba

| Rol | Correo | Qué puede hacer |
|---|---|---|
| Administrador | `admin@ricambio.test` | Todo |
| Vendedor | `ventas@ricambio.test` | Ventas, caja, clientes, taller, inventario sin costos |
| Técnico | `tecnico@ricambio.test` | Sus órdenes, máquinas, clientes, inventario sin costos |

Las contraseñas están en `database/seeders/DatabaseSeeder.php` y `DemoSeeder.php`. **Cámbielas** antes de usar datos reales.

## 3. Recorrido de prueba (≈ 30 minutos)

Marque cada punto cuando lo compruebe.

**Inventario e importación**
- [ ] *Repuestos*: hay 263 referencias; buscar "resistencia" y abrir una. Ver kardex, precios por tipo de cliente y fotos.
- [ ] *Importaciones → IMP-01*: la hoja de costeo tiene las mismas columnas del Excel. La referencia 502140 aparece en rojo (posible venta bajo costo).
- [ ] Exportar la hoja de costeo a Excel y a PDF.

**Compras nacionales**
- [ ] *Compras → + Compra*: proveedor nacional, contado, IVA 19 %. Agregar 2 productos (uno nuevo con "+ Producto que no está en el inventario"). Recibir.
- [ ] Verificar que el stock subió (kardex: "Entrada por compra nacional") y que en *Caja* aparece el egreso.
- [ ] Una compra a **crédito**: no sale de caja; registrar un pago parcial; ver "Cuentas por pagar" en Reportes.
- [ ] Anular una compra: el stock vuelve a bajar y su pago queda anulado.

**Ventas y caja**
- [ ] *+ Venta*: elegir un cliente técnico (la lista cambia sola a Técnico), agregar productos, pagar parte. Imprimir en **POS 80 mm** y en **carta**.
- [ ] Como **vendedor**, intentar vender por debajo del costo: el sistema lo impide.
- [ ] *Caja*: registrar un egreso (ej. Transporte, $15.000 en efectivo).
- [ ] *Caja → Cierre de hoy*: contar el efectivo; si no cuadra, el sistema exige explicar la diferencia. Cerrar.
- [ ] Con la caja cerrada, intentar registrar otro pago: debe bloquearse. Como **admin**, reabrir el día.

**Taller**
- [ ] *+ Orden* sobre una máquina: agregar mano de obra y repuestos (salen del inventario), subir fotos de **antes** y **después**, abonar, pasar a *Lista* y *Entregar*.
- [ ] Consultar la orden como cliente en <http://localhost:8000/consulta> con el código impreso.
- [ ] Ver la hoja de vida de la máquina con todo su historial.

**Reportes**
- [ ] *Reportes → Acumulado* (este mes, mes anterior): ventas, taller, utilidad bruta, gastos, resultado, cartera, cuentas por pagar y gráfico.
- [ ] *Diario*: navegar día por día; *Por operaciones*: ventas, compras, egresos.
- [ ] Exportar cada reporte a Excel y PDF y comparar los totales con la pantalla.

**Seguridad y respaldo**
- [ ] *Respaldos → Crear respaldo ahora*; descargar el .zip y verificar que trae `database.json` (MySQL) o `database.sqlite` y la carpeta `fotos`.
- [ ] Ingresar como técnico: no ve ventas, caja, costos, usuarios ni reportes.
- [ ] Modo oscuro, menú contraído (flecha en el borde del menú) y uso desde el celular.
- [ ] *Administración → Eventos*: ver quién ingresó (y los intentos fallidos), qué se creó, cambió o anuló, con el antes y el después de cada campo, el equipo y la IP. Filtrar por usuario, acción, módulo y fechas; exportar a Excel o PDF.
- [ ] En una venta, orden, repuesto, cliente, compra o importación, botón *Historial*: toda la vida de ese registro.

## 4. Antes de usar datos reales

1. En `.env`: `APP_ENV=production`, `APP_DEBUG=false` y `APP_URL` con la dirección real.
2. Base limpia: `php artisan migrate:fresh --seed --force` (carga solo catálogos y la factura 8724, **sin** datos de demostración).
3. Cambiar la contraseña del administrador y crear los usuarios reales.
4. Revisar *Configuración*: datos de la empresa, TRM, IVA como costo, listas de precio e impresión predeterminada.
5. Dejar `iniciar.bat` corriendo (incluye el respaldo diario) y descargar un respaldo cada semana fuera del equipo.

## 5. Pruebas automáticas

```bash
php artisan test
```

Cubren, entre otros: las 46 filas del Excel, las 263 líneas de la factura, kardex contra stock, costo promedio, ventas, caja y cierres, compras, reportes, permisos por rol, fotos, respaldos y que todas las pantallas cargan.
