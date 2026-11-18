# Ricambio Caffè — notas para agentes

Laravel 13 + Blade + Tailwind 4 + Alpine. MySQL 8 (ServBay, bases ricambio_caffe y ricambio_demo); SQLite sigue funcionando cambiando `.env`. Todo el texto de la interfaz va en español.

- Lee `docs/ANALISIS.md` antes de tocar costeo o precios: explica la fórmula del Excel del cliente.
- El stock solo cambia a través de `App\Services\InventarioService` (deja kardex y costo promedio). No escribas `productos.stock` directamente.
- Ventas y órdenes no se borran: se anulan o se cancelan, devolviendo el stock.
- `CosteoImportacion` es pura (sin base de datos); `tests/Unit/CosteoImportacionTest.php` fija la paridad con el Excel. Si cambias la fórmula, esas pruebas deben seguir pasando.
- Tailwind 4: una clase propia que se use dentro de `@apply` se declara con `@utility` (ver `resources/css/app.css`).
- Verifica con `php artisan test` y `npm run build`.
