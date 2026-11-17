# Análisis y diseño — Ricambio Caffè (inventario, ventas y taller de máquinas de café)

## 1. Fuentes analizadas

| Fuente | Qué contiene | Qué se tomó |
|---|---|---|
| `PRECIOS IMPORTACIONES.xlsx` (4 hojas) | Costeo por línea de cada importación de repuestos | Toda la cadena de cálculo de costo y precio (sección 2) |
| `8724.PDF` | Factura 8724 de Nuova Ricambi S.r.l. (Carugate, Italia) del 28/08/2026 | 263 referencias, 2.451 unidades, 4.435,05 EUR + 1.150 EUR de transporte (5.585,05 EUR). Peso neto 79,5 kg. Se carga como la primera importación |
| Proyecto *control-mantenimiento* (Laravel) | Órdenes de mantenimiento, técnicos, abonos, stock | Anular en vez de borrar, abonos parciales, código de consulta de órdenes, precio técnico, stock mínimo, kardex |

## 2. La fórmula actual del Excel (columna por columna)

```
E  CONVERSIÓN      = valor_euros × 3800                  (TRM fija)
G  ARANCELES       = E × 1,10                            (arancel 10 %)
H  IVA             = G × 1,19                            (IVA importación 19 %)
   ENVÍO           = hojas 1-2: 59.000 fijo por línea
                     hojas 3-4: 59 COP/gramo × peso (g)
   SUBTOTAL        = H + envío                           → costo puesto en bodega
   GANANCIA        = SUBTOTAL × 1,4  (o 1,2 en piezas caras)
   OTROS GASTOS    = GANANCIA × 1,25 / 1,3  (o 1,1)      → precio calculado
   POSIBLE VENTA   = manual (redondeado)
   MÁXIMO          = manual
   TOTAL UNIDADES  = CANTIDAD × precio calculado
```

Verificación: hoja 3, fila 2 (tornillo, 0,36 €, 50 g):
0,36×3800 = 1.368 → ×1,1 = 1.504,8 → ×1,19 = 1.790,71 → +2.950 envío = 4.740,71 → ×1,4 = 6.637,00 → ×1,3 = **8.628,10**. El motor de costeo del sistema reproduce este valor exacto (prueba automática `CosteoImportacionTest`).

## 3. Problemas encontrados y cómo se corrigen

1. **Envío fijo por línea se cobra por unidad.** En las hojas 1-2 se suman 59.000 a cada unidad y luego se multiplica por la cantidad: dos electroválvulas pagan 118.000 de envío aunque viajaron en el mismo paquete. → El sistema prorratea el flete **real** de la factura (por peso, por valor o tarifa por gramo).
2. **La tarifa de 59 COP/g está fija.** En la factura 8724: 1.150 € × 3.800 ÷ 79.505 g = **55 COP/g**. → Cada importación calcula su propia tarifa por gramo a partir del flete y del peso.
3. **TRM fija en 3.800.** → TRM por importación (editable); el valor por defecto sale de Configuración.
4. **Los factores de ganancia cambian a mano** (1,4/1,25, 1,4/1,3, 1,2/1,1) sin regla escrita. → Se formaliza como regla: costo puesto ≤ umbral (2.000.000) usa 1,4 × 1,3; por encima usa 1,2 × 1,1. Cada línea puede sobrescribir sus factores.
5. **Celdas sueltas:** la fila 2 de la hoja 1 tiene el valor `110200` escrito a mano en vez de la fórmula; las filas 6 de la hoja 1 calculan sobre vacíos; `SUM(J2+J3+J4+J5)` deja por fuera filas nuevas. → En el sistema no hay celdas: todo se recalcula desde los datos.
6. **IVA de importación como costo.** Si la empresa es responsable de IVA, ese IVA es descontable y no debería inflar el costo. → Interruptor en Configuración (por defecto igual al Excel: sí suma al costo).
7. **Las hojas 3 y 4 son el costeo de esta misma factura 8724, pero solo cubren 35 de 263 referencias** y tienen precios redondeados a mano (8,685 € → 8,69 €). Además hay **dos errores de digitación con dinero real**:

   | Código | Repuesto | Excel (hoja 3) | Factura 8724 | Efecto |
   |---|---|---|---|---|
   | 401390 | Junta OR 2062 | 0,46 € (fila 17) | **0,045 €** | Costeada 10 veces más cara |
   | 502140 | O-ring Viton resistencia | 0,09 € (fila 28) | **0,90 €** | Costeada 10 veces más barata: su "posible venta" de $3.000 queda **por debajo del costo real** |

   → El sistema usa siempre el precio exacto de la factura, conserva del Excel lo que solo existe allí (peso, factores por línea, posible venta y máximo de esas 35 referencias, `database/data/excel_8724_hojas3y4.json`) y **marca en rojo** cualquier "posible venta" o "máximo" que quede por debajo del costo puesto.
8. **Tarifa por gramo con pesos incompletos.** Prorratear el flete por peso cuando solo algunas líneas tienen peso haría caer todo el flete en esas piezas. → El sistema solo prorratea por peso si todas las líneas lo tienen; si no, prorratea por valor y lo avisa.
9. **No existe un solo precio.** El Excel calcula un precio, pero en la práctica se vende distinto a técnicos, talleres y público. → Listas de precio (sección 4).

## 4. Listas de precio

El **precio público** de cada producto es el "precio calculado" del Excel. Cada lista aplica un ajuste sobre ese precio, con un piso de margen mínimo sobre el costo y el tope del precio máximo:

| Lista | Ajuste sobre público | Margen mínimo sobre costo |
|---|---|---|
| Usuario final (público) | 0 % | 30 % |
| Cliente frecuente / empresa | −8 % | 25 % |
| Técnico | −15 % | 20 % |
| Distribuidor / proveedor | −25 % | 12 % |

Además, a cualquier producto se le puede fijar un precio manual por lista. Todos los porcentajes se editan en *Configuración → Listas de precio*. A cada cliente se le asigna su lista, y la venta o la orden de servicio la toma automáticamente.

## 5. Módulos

- **Inventario:** productos (código del proveedor, categoría, compatibilidad/marca, ubicación, peso, stock mínimo), kardex de movimientos, ajustes con motivo, costo promedio ponderado.
- **Importaciones (compras):** encabezado (proveedor, factura, TRM, arancel, IVA, flete, método de prorrateo) y líneas; vista previa del costeo línea por línea como el Excel; al **recibir** entra el stock y se actualizan costos y precios.
- **Ventas (mostrador):** cliente → lista de precio → líneas con stock validado; pagos parciales; anulación que devuelve el stock.
- **Taller:** máquinas de los clientes (marca, modelo, serie, tipo), órdenes de servicio con estados, diagnóstico, mano de obra (catálogo de servicios con tarifas), repuestos que descuentan el inventario, bitácora de todo lo hecho, garantía y próximo mantenimiento preventivo, código de consulta para el cliente.
- **Terceros:** clientes (con tipo y lista de precio), proveedores (nacionales e internacionales con moneda), técnicos (con comisión sobre la mano de obra).
- **Panel:** stock bajo, órdenes abiertas por estado, ventas del mes, valor del inventario.

## 6. Decisiones técnicas

- Laravel 13 + Blade + Tailwind 4 + Alpine.js, igual que el proyecto de mantenimiento, para que el equipo trabaje con el mismo stack.
- MySQL 8 (ServBay) como base principal; SQLite sigue funcionando cambiando `.env`. Los respaldos funcionan con los dos y pasan datos de uno a otro.
- Dinero en pesos enteros (COP no usa centavos en la práctica); precios en moneda extranjera con 4 decimales, como la factura.
- Nada se borra si tiene historia: ventas y órdenes se **anulan**; productos y terceros se **desactivan**.
