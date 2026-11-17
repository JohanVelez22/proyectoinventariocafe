<?php

namespace Tests\Unit;

use App\Services\CosteoImportacion;
use PHPUnit\Framework\TestCase;

/**
 * Paridad con "PRECIOS IMPORTACIONES.xlsx": los valores esperados son los que calcula Excel en cada celda.
 */
class CosteoImportacionTest extends TestCase
{
    private function calcular(array $params, array $linea): array
    {
        return (new CosteoImportacion)->calcular($params + ['trm' => 3800, 'arancel_pct' => 10, 'iva_pct' => 19, 'iva_como_costo' => true], [$linea])['lineas'][0];
    }

    /** Hoja 3, fila 2: TORNILLO NIQUELADO 0,36 € · 50 g · 59 COP/g · ×1,4 × 1,3 */
    public function test_hoja3_fila2_envio_por_gramo(): void
    {
        $c = $this->calcular(['metodo_flete' => 'tarifa_gramo', 'tarifa_gramo' => 59],
            ['cantidad' => 1, 'precio_moneda' => 0.36, 'peso_g' => 50, 'factor_ganancia' => 1.4, 'factor_gastos' => 1.3]);

        $this->assertEqualsWithDelta(1368, $c['valor_cop'], 0.001);             // E2
        $this->assertEqualsWithDelta(1504.8, $c['con_arancel'], 0.001);         // G2
        $this->assertEqualsWithDelta(1790.712, $c['con_iva'], 0.001);           // H2
        $this->assertEqualsWithDelta(2950, $c['flete_unitario'], 0.001);        // K2
        $this->assertEqualsWithDelta(4740.712, $c['costo_unitario'], 0.001);    // M2
        $this->assertEqualsWithDelta(6636.9968, $c['con_ganancia'], 0.001);     // N2
        $this->assertEqualsWithDelta(8628.09584, $c['precio_calculado'], 0.001); // O2
    }

    /** Hoja 3, fila 7: MOTORE PER POMPA 170 € · 3000 g · total unidades 1.861.157,48 */
    public function test_hoja3_fila7_motor(): void
    {
        $c = $this->calcular(['metodo_flete' => 'tarifa_gramo', 'tarifa_gramo' => 59],
            ['cantidad' => 1, 'precio_moneda' => 170, 'peso_g' => 3000, 'factor_ganancia' => 1.4, 'factor_gastos' => 1.3]);

        $this->assertEqualsWithDelta(1022614, $c['costo_unitario'], 0.001);
        $this->assertEqualsWithDelta(1861157.48, $c['total_venta'], 0.001);
    }

    /** Hoja 1, fila 5: MOLINO FIORENZATO 612 € · envío 767.000 · ×1,2 × 1,1 → 5.030.797,728 */
    public function test_hoja1_fila5_molino_envio_fijo(): void
    {
        $c = $this->calcular(['metodo_flete' => 'fijo_linea', 'fijo_linea_cop' => 767000],
            ['cantidad' => 1, 'precio_moneda' => 612, 'factor_ganancia' => 1.2, 'factor_gastos' => 1.1]);

        $this->assertEqualsWithDelta(3811210.4, $c['costo_unitario'], 0.001);   // J5
        $this->assertEqualsWithDelta(5030797.728, $c['precio_calculado'], 0.001); // L5
    }

    /** Corrección: el envío fijo por línea se reparte entre las unidades, no se cobra en cada una. */
    public function test_envio_fijo_por_linea_se_divide_entre_unidades(): void
    {
        $c = $this->calcular(['metodo_flete' => 'fijo_linea', 'fijo_linea_cop' => 59000],
            ['cantidad' => 2, 'precio_moneda' => 31, 'factor_ganancia' => 1.4, 'factor_gastos' => 1.25]);

        $this->assertEqualsWithDelta(29500, $c['flete_unitario'], 0.001);
    }

    /** Regla por defecto: costo puesto alto usa factores 1,2 × 1,1; bajo usa 1,4 × 1,3. */
    public function test_regla_de_factores_por_umbral(): void
    {
        $costeo = new CosteoImportacion;
        $r = $costeo->calcular(['trm' => 3800], [
            ['cantidad' => 1, 'precio_moneda' => 10],
            ['cantidad' => 1, 'precio_moneda' => 800],
        ])['lineas'];

        $this->assertSame([1.4, 1.3], [$r[0]['factor_ganancia'], $r[0]['factor_gastos']]);
        $this->assertSame([1.2, 1.1], [$r[1]['factor_ganancia'], $r[1]['factor_gastos']]);
    }

    /** El flete prorrateado por peso suma exactamente el flete de la factura. */
    public function test_prorrateo_por_peso_reparte_todo_el_flete(): void
    {
        $r = (new CosteoImportacion)->calcular(['trm' => 3800, 'metodo_flete' => 'prorrateo_peso', 'flete_moneda' => 100], [
            ['cantidad' => 2, 'precio_moneda' => 5, 'peso_g' => 100],
            ['cantidad' => 1, 'precio_moneda' => 50, 'peso_g' => 800],
        ]);

        $this->assertEqualsWithDelta(380000, $r['totales']['flete'], 0.01);
        $this->assertEqualsWithDelta(380000 / 1000, $r['totales']['tarifa_gramo_efectiva'], 0.0001);
        // La pieza pesada absorbe 80 % del flete
        $this->assertEqualsWithDelta(304000, $r['lineas'][1]['flete_unitario'], 0.01);
    }

    /**
     * Las 46 filas con datos de las 4 hojas del Excel, extraídas con sus valores calculados por Excel
     * (tests/Unit/excel_precios_importaciones.json). Hojas 1-2: envío fijo por unidad; hojas 3-4: COP/g × peso.
     */
    public function test_todas_las_filas_del_excel_coinciden(): void
    {
        $filas = json_decode(file_get_contents(__DIR__.'/excel_precios_importaciones.json'), true);
        $this->assertCount(46, $filas);

        foreach ($filas as $f) {
            $params = isset($f['tarifa'])
                ? ['metodo_flete' => 'tarifa_gramo', 'tarifa_gramo' => $f['tarifa']]
                // En el Excel el envío fijo se suma a cada unidad: equivale a fijo por línea × cantidad
                : ['metodo_flete' => 'fijo_linea', 'fijo_linea_cop' => $f['envio'] * $f['cantidad']];
            $c = $this->calcular($params, ['cantidad' => $f['cantidad'], 'precio_moneda' => $f['eur'],
                'peso_g' => $f['peso'] ?? null, 'factor_ganancia' => $f['fg'], 'factor_gastos' => $f['fx']]);

            $donde = "hoja {$f['hoja']} fila {$f['fila']}";
            $this->assertEqualsWithDelta($f['costo'], $c['costo_unitario'], 0.01, "Subtotal $donde");
            $this->assertEqualsWithDelta($f['precio'], $c['precio_calculado'], 0.05, "Precio $donde");
        }
    }

    /** Con pesos incompletos no se prorratea por peso: el flete no puede caer entero sobre unas pocas piezas. */
    public function test_pesos_incompletos_prorratean_por_valor(): void
    {
        $r = (new CosteoImportacion)->calcular(['trm' => 3800, 'metodo_flete' => 'prorrateo_peso', 'flete_moneda' => 100], [
            ['cantidad' => 1, 'precio_moneda' => 10, 'peso_g' => 500],
            ['cantidad' => 1, 'precio_moneda' => 30],
        ]);

        $this->assertEqualsWithDelta(95000, $r['lineas'][0]['flete_unitario'], 0.01); // 25 % del valor
        $this->assertEqualsWithDelta(285000, $r['lineas'][1]['flete_unitario'], 0.01);
        $this->assertNull($r['totales']['tarifa_gramo_efectiva']);
        $this->assertNotEmpty($r['totales']['avisos']);
    }

    public function test_iva_descontable_no_suma_al_costo(): void
    {
        $c = $this->calcular(['iva_como_costo' => false], ['cantidad' => 1, 'precio_moneda' => 1]);

        $this->assertEqualsWithDelta(4180, $c['costo_unitario'], 0.001);
    }
}
