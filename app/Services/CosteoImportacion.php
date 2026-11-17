<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Importacion;

/**
 * Motor de costeo de importaciones. Reproduce la hoja "PRECIOS IMPORTACIONES.xlsx":
 *
 *   valor COP     = precio × TRM                      (col. CONVERSIÓN)
 *   + arancel     = valor COP × (1 + arancel %)       (col. ARANCELES)
 *   + IVA         = anterior × (1 + IVA %)            (col. IVA)
 *   + envío       = flete unitario (según método)     (col. ENVÍO / VALOR ENV)
 *   = costo       → costo puesto en bodega            (col. SUBTOTAL)
 *   × ganancia    = costo × factor ganancia           (col. GANANCIA)
 *   × gastos      = anterior × factor otros gastos    (col. OTROS GASTOS) → precio público
 *   total línea   = cantidad × precio público         (col. TOTAL UNIDADES)
 *
 * Mejoras sobre el Excel: el flete real de la factura se prorratea (por peso o por valor) en vez de
 * sumar un fijo por unidad, y los otros costos de nacionalización se reparten por valor.
 *
 * Es una clase pura (sin base de datos) para poder probarla contra el Excel celda por celda.
 */
class CosteoImportacion
{
    /**
     * @param  array  $parametros  trm, arancel_pct, iva_pct, iva_como_costo, metodo_flete, flete_moneda,
     *                             otros_costos_cop, tarifa_gramo, fijo_linea_cop, umbral_costo_alto,
     *                             factor_ganancia, factor_gastos, factor_ganancia_alto, factor_gastos_alto
     * @param  array  $lineas  cada una: cantidad, precio_moneda, peso_g?, factor_ganancia?, factor_gastos?
     * @return array{lineas: array, totales: array}
     */
    public function calcular(array $parametros, array $lineas): array
    {
        $p = $parametros + self::parametrosPorDefecto();
        $trm = (float) $p['trm'];
        $fArancel = 1 + (float) $p['arancel_pct'] / 100;
        $fIva = $p['iva_como_costo'] ? 1 + (float) $p['iva_pct'] / 100 : 1;

        // Bases de prorrateo (totales de la factura)
        $valorTotal = 0.0;
        $pesoTotal = 0.0;
        $sinPeso = 0;
        foreach ($lineas as $l) {
            $valorTotal += (float) $l['cantidad'] * (float) $l['precio_moneda'];
            $pesoTotal += (float) $l['cantidad'] * (float) ($l['peso_g'] ?? 0);
            if ((float) ($l['peso_g'] ?? 0) <= 0) {
                $sinPeso++;
            }
        }

        $fleteCop = (float) $p['flete_moneda'] * $trm;
        $otrosCop = (float) $p['otros_costos_cop'];
        $metodo = $p['metodo_flete'];
        // El prorrateo por peso solo es justo si TODAS las líneas tienen peso; con pesos incompletos
        // el flete caería entero sobre las piezas pesadas. En ese caso se prorratea por valor y se avisa.
        $avisos = [];
        if ($metodo === 'prorrateo_peso' && $sinPeso > 0) {
            $metodo = 'prorrateo_valor';
            $avisos[] = "Hay {$sinPeso} línea(s) sin peso: el flete se prorrateó por valor. Registre el peso de todas para prorratear por peso.";
        }
        if ($metodo === 'tarifa_gramo' && $sinPeso > 0) {
            $avisos[] = "Hay {$sinPeso} línea(s) sin peso: con tarifa por gramo su envío queda en $0.";
        }
        $tarifaGramoEfectiva = $sinPeso === 0 && $pesoTotal > 0 ? $fleteCop / $pesoTotal : null;

        $resultado = [];
        $tot = ['valor_moneda' => 0, 'valor_cop' => 0, 'arancel' => 0, 'iva' => 0, 'flete' => 0, 'otros' => 0,
            'costo' => 0, 'venta' => 0, 'unidades' => 0];

        foreach ($lineas as $i => $l) {
            $cant = (float) $l['cantidad'];
            $precio = (float) $l['precio_moneda'];
            $peso = (float) ($l['peso_g'] ?? 0);

            $valorCop = $precio * $trm;
            $conArancel = $valorCop * $fArancel;
            $conIva = $conArancel * $fIva;

            $fleteUnit = match ($metodo) {
                'tarifa_gramo' => (float) $p['tarifa_gramo'] * $peso,
                'prorrateo_peso' => $fleteCop * ($peso / $pesoTotal),
                'fijo_linea' => $cant > 0 ? (float) $p['fijo_linea_cop'] / $cant : 0,
                default => $valorTotal > 0 ? $fleteCop * ($precio / $valorTotal) : 0,
            };
            $otrosUnit = $valorTotal > 0 ? $otrosCop * ($precio / $valorTotal) : 0;

            $costo = $conIva + $fleteUnit + $otrosUnit;

            $alto = $costo > (float) $p['umbral_costo_alto'];
            $fg = (float) ($l['factor_ganancia'] ?? 0) ?: (float) ($alto ? $p['factor_ganancia_alto'] : $p['factor_ganancia']);
            $fx = (float) ($l['factor_gastos'] ?? 0) ?: (float) ($alto ? $p['factor_gastos_alto'] : $p['factor_gastos']);

            $conGanancia = $costo * $fg;
            $precioCalculado = $conGanancia * $fx;

            $resultado[$i] = [
                'valor_cop' => $valorCop,
                'con_arancel' => $conArancel,
                'con_iva' => $conIva,
                'flete_unitario' => $fleteUnit,
                'otros_unitario' => $otrosUnit,
                'costo_unitario' => $costo,
                'factor_ganancia' => $fg,
                'factor_gastos' => $fx,
                'con_ganancia' => $conGanancia,
                'precio_calculado' => $precioCalculado,
                'costo_total' => $costo * $cant,
                'total_venta' => $precioCalculado * $cant,
                'margen_pct' => $costo > 0 ? ($precioCalculado / $costo - 1) * 100 : 0,
            ];

            $tot['valor_moneda'] += $precio * $cant;
            $tot['valor_cop'] += $valorCop * $cant;
            $tot['arancel'] += ($conArancel - $valorCop) * $cant;
            $tot['iva'] += ($conIva - $conArancel) * $cant;
            $tot['flete'] += $fleteUnit * $cant;
            $tot['otros'] += $otrosUnit * $cant;
            $tot['costo'] += $costo * $cant;
            $tot['venta'] += $precioCalculado * $cant;
            $tot['unidades'] += $cant;
        }

        $tot['flete_factura_cop'] = $fleteCop;
        $tot['tarifa_gramo_efectiva'] = $tarifaGramoEfectiva;
        $tot['peso_total_g'] = $pesoTotal;
        $tot['utilidad'] = $tot['venta'] - $tot['costo'];
        $tot['avisos'] = $avisos;

        return ['lineas' => $resultado, 'totales' => $tot];
    }

    /** Costea una importación guardada. */
    public function paraImportacion(Importacion $imp): array
    {
        $imp->loadMissing('items');
        $params = [
            'trm' => $imp->trm,
            'arancel_pct' => $imp->arancel_pct,
            'iva_pct' => $imp->iva_pct,
            'iva_como_costo' => $imp->iva_como_costo,
            'metodo_flete' => $imp->metodo_flete,
            'flete_moneda' => $imp->flete_moneda,
            'otros_costos_cop' => $imp->otros_costos_cop,
            'tarifa_gramo' => $imp->tarifa_gramo ?? 0,
            'fijo_linea_cop' => $imp->fijo_linea_cop ?? 0,
        ] + self::parametrosDesdeConfiguracion();

        $lineas = $imp->items->map(fn ($it) => [
            'cantidad' => $it->cantidad, 'precio_moneda' => $it->precio_moneda, 'peso_g' => $it->peso_g,
            'factor_ganancia' => $it->factor_ganancia, 'factor_gastos' => $it->factor_gastos,
        ])->values()->all();

        $calc = $this->calcular($params, $lineas);
        // re-indexar por id de item
        $porItem = [];
        foreach ($imp->items->values() as $i => $it) {
            $porItem[$it->id] = $calc['lineas'][$i];
        }
        $calc['lineas'] = $porItem;

        return $calc;
    }

    public static function parametrosPorDefecto(): array
    {
        return [
            'trm' => 3800, 'arancel_pct' => 10, 'iva_pct' => 19, 'iva_como_costo' => true,
            'metodo_flete' => 'prorrateo_valor', 'flete_moneda' => 0, 'otros_costos_cop' => 0,
            'tarifa_gramo' => 0, 'fijo_linea_cop' => 0,
            'umbral_costo_alto' => 2000000,
            'factor_ganancia' => 1.4, 'factor_gastos' => 1.3,
            'factor_ganancia_alto' => 1.2, 'factor_gastos_alto' => 1.1,
        ];
    }

    public static function parametrosDesdeConfiguracion(): array
    {
        return [
            'umbral_costo_alto' => Configuracion::num('umbral_costo_alto'),
            'factor_ganancia' => Configuracion::num('factor_ganancia'),
            'factor_gastos' => Configuracion::num('factor_gastos'),
            'factor_ganancia_alto' => Configuracion::num('factor_ganancia_alto'),
            'factor_gastos_alto' => Configuracion::num('factor_gastos_alto'),
        ];
    }
}
