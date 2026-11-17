<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Importacion;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Venta;
use Illuminate\Http\Request;

/**
 * Arma los datos tabulares de cada listado para exportarlos a Excel o PDF con los mismos
 * filtros que el usuario tiene en pantalla. Cada conjunto devuelve:
 * titulo, columnas [[nombre, tipo]], filas (arrays) y, opcional, totales y subtitulo.
 * tipo: texto | numero | pesos | decimal | moneda
 */
class ReporteDatos
{
    public const CONJUNTOS = ['inventario', 'ventas', 'ordenes', 'clientes', 'proveedores', 'maquinas', 'kardex', 'importacion'];

    public function __construct(private PrecioService $precios, private CosteoImportacion $costeo) {}

    public function armar(string $conjunto, Request $r): array
    {
        abort_unless(in_array($conjunto, self::CONJUNTOS, true), 404);

        return $this->{$conjunto}($r);
    }

    private function inventario(Request $r): array
    {
        $admin = $r->user()->rol === 'admin';
        $listas = ListaPrecio::activas()->get();
        $q = Producto::with('categoria', 'precios')->buscar($r->q)
            ->when($r->categoria, fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($r->estado === 'bajo', fn ($q) => $q->stockBajo())
            ->when($r->estado === 'agotado', fn ($q) => $q->where('stock', '<=', 0))
            ->when($r->estado === 'inactivo', fn ($q) => $q->where('activo', false), fn ($q) => $q->where('activo', true))
            ->orderBy('descripcion');

        $cols = [['Código', 'texto'], ['Descripción', 'texto'], ['Categoría', 'texto'], ['Ubicación', 'texto'], ['Stock', 'decimal'], ['Mínimo', 'decimal']];
        if ($admin) {
            array_push($cols, ['Costo promedio', 'pesos'], ['Valor inventario', 'pesos']);
        }
        foreach ($listas as $l) {
            $cols[] = [$l->nombre, 'pesos'];
        }

        $filas = [];
        $valor = 0;
        foreach ($q->get() as $p) {
            $f = [$p->codigo, $p->descripcion, $p->categoria?->nombre, $p->ubicacion, $p->stock, $p->stock_minimo];
            if ($admin) {
                array_push($f, $p->costo_promedio, $p->stock * $p->costo_promedio);
                $valor += $p->stock * $p->costo_promedio;
            }
            foreach ($listas as $l) {
                $f[] = $this->precios->precio($p, $l);
            }
            $filas[] = $f;
        }

        return ['titulo' => 'Inventario de repuestos', 'columnas' => $cols, 'filas' => $filas, 'horizontal' => true,
            'resumen' => array_filter(['Referencias' => count($filas), 'Valor al costo' => $admin ? (float) $valor : null])];
    }

    private function ventas(Request $r): array
    {
        abort_unless($r->user()->tieneRol('vendedor'), 403);
        $ventas = Venta::with('cliente', 'listaPrecio', 'pagos')
            ->when($r->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$t%"))))
            ->when($r->desde, fn ($q, $d) => $q->whereDate('fecha', '>=', $d))
            ->when($r->hasta, fn ($q, $d) => $q->whereDate('fecha', '<=', $d))
            ->latest('id')->get();

        return ['titulo' => 'Ventas', 'subtitulo' => $this->periodo($r),
            'columnas' => [['Número', 'texto'], ['Fecha', 'texto'], ['Cliente', 'texto'], ['Lista', 'texto'], ['Estado', 'texto'], ['Subtotal', 'pesos'], ['Descuento', 'pesos'], ['Total', 'pesos'], ['Pagado', 'pesos'], ['Saldo', 'pesos']],
            'filas' => $ventas->map(fn ($v) => [$v->numero, $v->fecha->format('d/m/Y'), $v->cliente->nombre, $v->listaPrecio->nombre, ucfirst($v->estado),
                $v->subtotal, $v->descuento, $v->total, $v->pagado, $v->saldo])->all(),
            'resumen' => ['Ventas' => $ventas->where('estado', 'activa')->count(), 'Total vendido' => (float) $ventas->where('estado', 'activa')->sum('total')]];
    }

    private function ordenes(Request $r): array
    {
        $ordenes = OrdenServicio::with('cliente', 'maquina', 'tecnico', 'pagos')
            ->when($r->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$t%"))))
            ->when($r->estado === 'abiertas' || ! $r->filled('estado'), fn ($q) => $q->abiertas())
            ->when($r->filled('estado') && ! in_array($r->estado, ['abiertas', 'todas']), fn ($q) => $q->where('estado', $r->estado))
            ->when($r->tecnico, fn ($q, $t) => $q->where('tecnico_id', $t))
            ->latest('id')->get();

        return ['titulo' => 'Órdenes de servicio', 'horizontal' => true,
            'columnas' => [['Orden', 'texto'], ['Ingreso', 'texto'], ['Cliente', 'texto'], ['Máquina', 'texto'], ['Serie', 'texto'], ['Técnico', 'texto'], ['Estado', 'texto'], ['Mano de obra', 'pesos'], ['Repuestos', 'pesos'], ['Total', 'pesos'], ['Saldo', 'pesos']],
            'filas' => $ordenes->map(fn ($o) => [$o->numero, $o->fecha_ingreso->format('d/m/Y'), $o->cliente->nombre, trim($o->maquina->marca.' '.$o->maquina->modelo), $o->maquina->serie,
                $o->tecnico?->nombre, $o->estado_nombre, $o->total_mano_obra, $o->total_repuestos, $o->total, $o->saldo])->all(),
            'resumen' => ['Órdenes' => $ordenes->count(), 'Total' => (float) $ordenes->sum('total')]];
    }

    private function clientes(Request $r): array
    {
        $c = Cliente::with('listaPrecio')->withCount('maquinas')
            ->when($r->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('nombre', 'like', "%$t%")->orWhere('documento', 'like', "%$t%")))
            ->when($r->tipo, fn ($q, $t) => $q->where('tipo', $t))->orderBy('nombre')->get();

        return ['titulo' => 'Clientes', 'horizontal' => true,
            'columnas' => [['Nombre', 'texto'], ['Documento', 'texto'], ['Tipo', 'texto'], ['Lista de precio', 'texto'], ['Teléfono', 'texto'], ['Correo', 'texto'], ['Ciudad', 'texto'], ['Máquinas', 'numero']],
            'filas' => $c->map(fn ($x) => [$x->nombre, trim($x->tipo_documento.' '.$x->documento), $x->tipo_nombre, $x->listaPrecio->nombre, $x->telefono, $x->email, $x->ciudad, $x->maquinas_count])->all()];
    }

    private function proveedores(Request $r): array
    {
        abort_unless($r->user()->rol === 'admin', 403);
        $p = Proveedor::withCount('productos')->orderBy('nombre')->get();

        return ['titulo' => 'Proveedores',
            'columnas' => [['Nombre', 'texto'], ['NIT / VAT', 'texto'], ['Tipo', 'texto'], ['País', 'texto'], ['Moneda', 'texto'], ['Teléfono', 'texto'], ['Correo', 'texto'], ['Productos', 'numero']],
            'filas' => $p->map(fn ($x) => [$x->nombre, $x->documento, ucfirst($x->tipo), $x->pais, $x->moneda, $x->telefono, $x->email, $x->productos_count])->all()];
    }

    private function maquinas(Request $r): array
    {
        $m = Maquina::with('cliente')->withCount('ordenes')
            ->when($r->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('marca', 'like', "%$t%")->orWhere('modelo', 'like', "%$t%")->orWhere('serie', 'like', "%$t%")))
            ->orderBy('marca')->get();

        return ['titulo' => 'Máquinas de clientes', 'horizontal' => true,
            'columnas' => [['Marca', 'texto'], ['Modelo', 'texto'], ['Tipo', 'texto'], ['Serie', 'texto'], ['Cliente', 'texto'], ['Ubicación', 'texto'], ['Servicios', 'numero'], ['Próximo mantenimiento', 'texto']],
            'filas' => $m->map(fn ($x) => [$x->marca, $x->modelo, $x->tipo_nombre, $x->serie, $x->cliente->nombre, $x->ubicacion, $x->ordenes_count, $x->proximo_mantenimiento?->format('d/m/Y')])->all()];
    }

    private function kardex(Request $r): array
    {
        $p = Producto::findOrFail($r->integer('producto'));
        $admin = $r->user()->rol === 'admin';
        $cols = [['Fecha', 'texto'], ['Movimiento', 'texto'], ['Detalle', 'texto'], ['Cantidad', 'decimal'], ['Saldo', 'decimal']];
        if ($admin) {
            array_push($cols, ['Costo unitario', 'pesos'], ['Costo promedio', 'pesos']);
        }

        return ['titulo' => "Kardex {$p->codigo}", 'subtitulo' => $p->descripcion, 'columnas' => $cols,
            'filas' => $p->movimientos()->with('user')->get()->map(fn ($m) => array_merge(
                [$m->created_at->format('d/m/Y H:i'), $m->tipo_nombre, $m->detalle, $m->cantidad, $m->saldo],
                $admin ? [$m->costo_unitario, $m->costo_promedio] : []))->all()];
    }

    private function importacion(Request $r): array
    {
        abort_unless($r->user()->rol === 'admin', 403);
        $imp = Importacion::with('items', 'proveedor')->findOrFail($r->integer('id'));
        $calc = $this->costeo->paraImportacion($imp);
        $t = $calc['totales'];

        return ['titulo' => "Costeo {$imp->numero}", 'horizontal' => true,
            'subtitulo' => "{$imp->proveedor->nombre} · factura {$imp->factura_proveedor} · {$imp->fecha->format('d/m/Y')} · TRM ".number_format($imp->trm, 2, ',', '.')." · arancel {$imp->arancel_pct}% · IVA {$imp->iva_pct}%",
            'columnas' => [['Cant.', 'decimal'], ['Código', 'texto'], ['Descripción', 'texto'], ["Valor {$imp->moneda}", 'moneda'], ['Conversión', 'pesos'],
                ['Aranceles', 'pesos'], ['IVA', 'pesos'], ['Peso g', 'numero'], ['Envío unit.', 'pesos'], ['Subtotal (costo)', 'pesos'], ['F. ganancia', 'decimal'],
                ['Ganancia', 'pesos'], ['F. gastos', 'decimal'], ['Otros gastos (precio)', 'pesos'], ['Posible venta', 'pesos'], ['Máximo', 'pesos'], ['Total unidades', 'pesos']],
            'filas' => $imp->items->map(function ($it) use ($calc) {
                $c = $calc['lineas'][$it->id];

                return [$it->cantidad, $it->codigo, $it->descripcion, $it->precio_moneda, $c['valor_cop'], $c['con_arancel'], $c['con_iva'], $it->peso_g,
                    $c['flete_unitario'] + $c['otros_unitario'], $c['costo_unitario'], $c['factor_ganancia'], $c['con_ganancia'], $c['factor_gastos'],
                    $c['precio_calculado'], $it->precio_sugerido, $it->precio_maximo, $c['total_venta']];
            })->all(),
            'resumen' => ['Unidades' => (int) round($t['unidades']), 'Costo puesto' => (float) $t['costo'], 'Venta proyectada' => (float) $t['venta'], 'Utilidad' => (float) $t['utilidad']]];
    }

    private function periodo(Request $r): ?string
    {
        if (! $r->desde && ! $r->hasta) {
            return null;
        }

        return 'Periodo: '.($r->desde ? date('d/m/Y', strtotime($r->desde)) : 'inicio').' a '.($r->hasta ? date('d/m/Y', strtotime($r->hasta)) : 'hoy');
    }
}
