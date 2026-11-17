<?php

namespace App\Support;

use App\Models;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * Trazabilidad: registra quién hizo qué, cuándo, desde qué equipo y qué valores cambiaron.
 * Los modelos con el rasgo App\Models\Concerns\Auditable se registran solos (creado, actualizado, anulado…);
 * los ingresos, respaldos y acciones del sistema se registran con Auditoria::registrar().
 * Un fallo al registrar nunca interrumpe la operación del usuario.
 */
class Auditoria
{
    private static bool $pausada = false;

    /** Clase → módulo (alias corto y estable que se guarda en la base). */
    public const TIPOS = [
        Models\Producto::class => 'producto', Models\ProductoPrecio::class => 'precio', Models\Categoria::class => 'categoria',
        Models\Venta::class => 'venta', Models\OrdenServicio::class => 'orden', Models\OrdenRepuesto::class => 'orden_repuesto',
        Models\OrdenTrabajo::class => 'orden_trabajo', Models\Importacion::class => 'importacion', Models\Compra::class => 'compra',
        Models\Cliente::class => 'cliente', Models\Proveedor::class => 'proveedor', Models\Tecnico::class => 'tecnico',
        Models\Maquina::class => 'maquina', Models\User::class => 'usuario', Models\Servicio::class => 'servicio',
        Models\ListaPrecio::class => 'lista', Models\ConceptoCaja::class => 'concepto', Models\Configuracion::class => 'configuracion',
        Models\Pago::class => 'pago', Models\MovimientoCaja::class => 'caja', Models\CierreCaja::class => 'cierre', Models\Foto::class => 'foto',
    ];

    public const MODULOS = [
        'producto' => 'Repuesto', 'precio' => 'Precio manual', 'categoria' => 'Categoría', 'venta' => 'Venta',
        'orden' => 'Orden de servicio', 'orden_repuesto' => 'Repuesto en orden', 'orden_trabajo' => 'Mano de obra',
        'importacion' => 'Importación', 'compra' => 'Compra', 'cliente' => 'Cliente', 'proveedor' => 'Proveedor',
        'tecnico' => 'Técnico', 'maquina' => 'Máquina', 'usuario' => 'Usuario', 'servicio' => 'Tarifa de servicio',
        'lista' => 'Lista de precio', 'concepto' => 'Concepto de caja', 'configuracion' => 'Configuración', 'pago' => 'Pago',
        'caja' => 'Movimiento de caja', 'cierre' => 'Cierre de caja', 'foto' => 'Foto', 'sesion' => 'Sesión',
        'respaldo' => 'Respaldo', 'sistema' => 'Sistema',
    ];

    /** Campos que no se registran: fechas internas, secretos y totales que se recalculan solos (el kardex ya los guarda). */
    private const IGNORAR = ['created_at', 'updated_at', 'remember_token', 'email_verified_at'];

    private const IGNORAR_POR_MODULO = [
        'producto' => ['stock', 'costo_promedio', 'ultimo_costo'],
        'orden' => ['total_mano_obra', 'total_repuestos', 'costo_repuestos', 'total', 'codigo_consulta'],
        'importacion' => ['tarifa_gramo'],
        'compra' => ['subtotal', 'iva', 'total'],
        'venta' => ['costo_total'],
        'cierre' => ['movimientos', 'por_metodo'],
    ];

    private const SECRETOS = ['password'];

    /** Llaves foráneas que se guardan con el nombre del registro (siguen legibles aunque ese registro cambie). */
    private const LLAVES = [
        'cliente_id' => ['clientes', 'nombre'], 'proveedor_id' => ['proveedores', 'nombre'], 'tecnico_id' => ['tecnicos', 'nombre'],
        'categoria_id' => ['categorias', 'nombre'], 'lista_precio_id' => ['listas_precio', 'nombre'], 'user_id' => ['users', 'name'],
        'concepto_caja_id' => ['conceptos_caja', 'nombre'], 'maquina_id' => ['maquinas', 'marca'], 'producto_id' => ['productos', 'codigo'],
        'servicio_id' => ['servicios', 'nombre'],
    ];

    public static function pausar(): void
    {
        self::$pausada = true;
    }

    public static function reanudar(): void
    {
        self::$pausada = false;
    }

    /** Ejecuta algo sin dejar eventos (cargas masivas: datos de demostración, restauraciones). */
    public static function sinRegistro(callable $fn): mixed
    {
        $antes = self::$pausada;
        self::$pausada = true;
        try {
            return $fn();
        } finally {
            self::$pausada = $antes;
        }
    }

    public static function registrar(string $accion, string $modulo, string $descripcion, ?Model $modelo = null,
        ?array $antes = null, ?array $despues = null, ?string $referencia = null, ?Models\User $usuario = null): void
    {
        if (self::$pausada) {
            return;
        }
        try {
            $usuario ??= auth()->user();
            $web = ! app()->runningInConsole() || app()->runningUnitTests();
            $datos = [
                'user_id' => $usuario?->id,
                // Un intento fallido no se atribuye a nadie: pudo ser cualquier persona escribiendo ese correo
                'usuario_nombre' => $usuario?->name ?? ($accion === 'login_fallido' ? 'Visitante' : 'Sistema'),
                'accion' => $accion,
                'modulo' => $modulo,
                'registro_id' => $modelo?->getKey(),
                'referencia' => $referencia !== null ? mb_substr($referencia, 0, 190) : ($modelo ? self::referencia($modelo) : null),
                'descripcion' => mb_substr($descripcion, 0, 255),
                'antes' => $antes ?: null,
                'despues' => $despues ?: null,
                'ip' => $web ? request()->ip() : null,
                'navegador' => $web ? mb_substr((string) request()->userAgent(), 0, 255) ?: null : 'Tarea programada / consola',
            ];
            try {
                Evento::create($datos);
            } catch (QueryException) {
                Evento::create(['user_id' => null] + $datos);
            }
        } catch (Throwable $e) {
            Log::warning('No se pudo registrar el evento: '.$e->getMessage());
        }
    }

    /* ─── Registro automático de modelos ───────────────────────────────── */

    public static function modeloCreado(Model $m): void
    {
        $modulo = self::TIPOS[$m::class] ?? null;
        if (! $modulo || self::$pausada) {
            return;
        }
        // Los movimientos de caja que nacen de un pago ya quedan registrados con el pago
        if ($modulo === 'caja' && $m->origen_type) {
            return;
        }
        $valores = self::limpiar($modulo, $m->getAttributes());
        self::registrar('creado', $modulo, self::MODULOS[$modulo].' creado: '.self::referencia($m), $m, null, self::conNombres($valores));
    }

    public static function modeloActualizado(Model $m): void
    {
        $modulo = self::TIPOS[$m::class] ?? null;
        if (! $modulo || self::$pausada) {
            return;
        }
        $cambios = self::limpiar($modulo, $m->getChanges(), false);
        if (! $cambios) {
            return;
        }
        $antes = array_intersect_key($m->getOriginal(), $cambios);
        foreach (self::SECRETOS as $s) {
            if (array_key_exists($s, $cambios)) {
                $cambios[$s] = '(cambiada)';
                $antes[$s] = '••••••••';
            }
        }
        [$accion, $texto] = self::accion($modulo, $m, $cambios);
        self::registrar($accion, $modulo, $texto, $m, self::conNombres($antes), self::conNombres($cambios));
    }

    public static function modeloEliminado(Model $m): void
    {
        $modulo = self::TIPOS[$m::class] ?? null;
        if (! $modulo || self::$pausada) {
            return;
        }
        self::registrar('eliminado', $modulo, self::MODULOS[$modulo].' eliminado: '.self::referencia($m), $m,
            self::conNombres(self::limpiar($modulo, $m->getAttributes())));
    }

    /** Anulaciones, cancelaciones, cambios de estado y cierres de caja tienen su propio nombre. */
    private static function accion(string $modulo, Model $m, array $cambios): array
    {
        $ref = self::referencia($m);
        $estado = $cambios['estado'] ?? null;
        if (in_array($estado, ['anulada', 'anulado'], true) || (($cambios['anulado'] ?? null) && in_array($modulo, ['pago', 'caja'], true))) {
            $motivo = $m->motivo_anulacion ?? null;

            return ['anulado', self::MODULOS[$modulo]." anulado: $ref".($motivo ? " · Motivo: $motivo" : '')];
        }
        if ($modulo === 'orden' && $estado === 'cancelada') {
            return ['cancelado', "Orden cancelada: $ref"];
        }
        if ($modulo === 'orden' && $estado) {
            return ['estado', "Orden $ref pasó a: ".(Models\OrdenServicio::ESTADOS[$estado] ?? $estado)];
        }
        if (in_array($modulo, ['importacion', 'compra'], true) && $estado === 'recibida') {
            return ['estado', self::MODULOS[$modulo]." recibida en el inventario: $ref"];
        }
        if ($modulo === 'cierre' && array_key_exists('abierto', $cambios)) {
            return $cambios['abierto'] ? ['reabierto', "Caja reabierta: $ref"] : ['cerrado', "Caja cerrada: $ref"];
        }
        if ($modulo === 'usuario' && array_key_exists('password', $cambios) && count($cambios) === 1) {
            return ['actualizado', "Contraseña cambiada: $ref"];
        }
        if (array_key_exists('activo', $cambios) && count($cambios) === 1) {
            return ['actualizado', self::MODULOS[$modulo].($cambios['activo'] ? ' activado: ' : ' desactivado: ').$ref];
        }

        return ['actualizado', self::MODULOS[$modulo]." actualizado: $ref"];
    }

    /** Texto corto que identifica el registro: V-104, 300000 · TORNILLO…, Café de la Plaza, ana@empresa.co */
    public static function referencia(Model $m): string
    {
        try {
            return match (true) {
                $m instanceof Models\Producto => trim($m->codigo.' · '.$m->descripcion),
                $m instanceof Models\Venta, $m instanceof Models\OrdenServicio, $m instanceof Models\Importacion, $m instanceof Models\Compra => (string) $m->numero,
                $m instanceof Models\User => "{$m->name} ({$m->email})",
                $m instanceof Models\Maquina => trim("{$m->marca} {$m->modelo}".($m->serie ? " · {$m->serie}" : '')),
                $m instanceof Models\Configuracion => self::etiqueta((string) $m->clave),
                $m instanceof Models\CierreCaja => 'Caja del '.Carbon::parse($m->fecha)->format('d/m/Y'),
                $m instanceof Models\ProductoPrecio => (DB::table('productos')->where('id', $m->producto_id)->value('codigo') ?? '?').' · '.
                    (DB::table('listas_precio')->where('id', $m->lista_precio_id)->value('nombre') ?? 'lista'),
                $m instanceof Models\OrdenRepuesto, $m instanceof Models\OrdenTrabajo => (DB::table('ordenes_servicio')->where('id', $m->orden_servicio_id)->value('numero') ?? 'Orden').' · '.$m->descripcion,
                $m instanceof Models\Pago => Formato::pesos((float) $m->monto).' · '.self::numeroDe($m->pagable_type, $m->pagable_id),
                $m instanceof Models\MovimientoCaja => ucfirst((string) $m->tipo).' '.Formato::pesos((float) $m->monto).
                    ' · '.(DB::table('conceptos_caja')->where('id', $m->concepto_caja_id)->value('nombre') ?? ''),
                $m instanceof Models\Foto => 'Foto de '.(self::MODULOS[$m->fotografiable_type === 'usuario' ? 'usuario' : $m->fotografiable_type] ?? $m->fotografiable_type).' #'.$m->fotografiable_id,
                default => (string) ($m->nombre ?? $m->name ?? '#'.$m->getKey()),
            };
        } catch (Throwable) {
            return '#'.$m->getKey();
        }
    }

    private static function numeroDe(?string $tipo, $id): string
    {
        $tabla = ['venta' => 'ventas', 'orden' => 'ordenes_servicio', 'compra' => 'compras', 'importacion' => 'importaciones'][$tipo] ?? null;

        return $tabla ? (string) (DB::table($tabla)->where('id', $id)->value('numero') ?? "#$id") : "#$id";
    }

    private static function limpiar(string $modulo, array $valores, bool $quitarVacios = true): array
    {
        $fuera = array_merge(self::IGNORAR, self::IGNORAR_POR_MODULO[$modulo] ?? []);
        $valores = array_diff_key($valores, array_flip($fuera));
        foreach (self::SECRETOS as $s) {
            if (array_key_exists($s, $valores)) {
                $valores[$s] = '(definida)';
            }
        }

        return $quitarVacios ? array_filter($valores, fn ($v) => $v !== null && $v !== '') : $valores;
    }

    /** cliente_id = 3 → "Café de la Plaza (#3)" */
    private static function conNombres(array $valores): array
    {
        foreach ($valores as $campo => $valor) {
            if (isset(self::LLAVES[$campo]) && is_numeric($valor)) {
                [$tabla, $col] = self::LLAVES[$campo];
                $nombre = DB::table($tabla)->where('id', $valor)->value($col);
                $valores[$campo] = $nombre !== null ? "$nombre (#$valor)" : "#$valor";
            }
        }

        return $valores;
    }

    /* ─── Presentación ───────────────────────────────────────────────── */

    private const ETIQUETAS = [
        'codigo' => 'Código', 'descripcion' => 'Descripción', 'nombre' => 'Nombre', 'name' => 'Nombre', 'email' => 'Correo',
        'password' => 'Contraseña', 'rol' => 'Rol', 'activo' => 'Activo', 'estado' => 'Estado', 'numero' => 'Número', 'fecha' => 'Fecha',
        'cliente_id' => 'Cliente', 'proveedor_id' => 'Proveedor', 'tecnico_id' => 'Técnico', 'categoria_id' => 'Categoría',
        'lista_precio_id' => 'Lista de precio', 'user_id' => 'Usuario', 'concepto_caja_id' => 'Concepto', 'maquina_id' => 'Máquina',
        'producto_id' => 'Repuesto', 'servicio_id' => 'Servicio', 'precio' => 'Precio', 'precio_publico' => 'Precio público',
        'precio_sugerido' => 'Precio sugerido', 'precio_maximo' => 'Precio máximo', 'stock_minimo' => 'Stock mínimo', 'ubicacion' => 'Ubicación',
        'marca_compatible' => 'Marca compatible', 'unidad' => 'Unidad', 'peso_g' => 'Peso (g)', 'telefono' => 'Teléfono', 'documento' => 'Documento',
        'tipo_documento' => 'Tipo de documento', 'direccion' => 'Dirección', 'ciudad' => 'Ciudad', 'contacto' => 'Contacto', 'notas' => 'Notas',
        'tipo' => 'Tipo', 'prioridad' => 'Prioridad', 'fecha_ingreso' => 'Fecha de ingreso', 'fecha_estimada' => 'Fecha estimada',
        'fecha_entrega' => 'Fecha de entrega', 'falla_reportada' => 'Falla reportada', 'diagnostico' => 'Diagnóstico',
        'trabajo_realizado' => 'Trabajo realizado', 'recomendaciones' => 'Recomendaciones', 'accesorios_recibidos' => 'Accesorios recibidos',
        'descuento' => 'Descuento', 'subtotal' => 'Subtotal', 'total' => 'Total', 'iva' => 'IVA', 'iva_pct' => 'IVA %', 'monto' => 'Monto',
        'metodo' => 'Método', 'referencia' => 'Referencia', 'anulado' => 'Anulado', 'motivo_anulacion' => 'Motivo de anulación',
        'garantia_dias' => 'Garantía (días)', 'garantia_hasta' => 'Garantía hasta', 'tarifa' => 'Tarifa', 'comision_pct' => 'Comisión %',
        'especialidad' => 'Especialidad', 'ajuste_pct' => 'Ajuste %', 'margen_minimo_pct' => 'Margen mínimo %', 'valor' => 'Valor',
        'clave' => 'Parámetro', 'trm' => 'TRM', 'arancel_pct' => 'Arancel %', 'flete_moneda' => 'Flete', 'factura_proveedor' => 'Factura del proveedor',
        'moneda' => 'Moneda', 'base_inicial' => 'Base inicial', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos', 'efectivo_esperado' => 'Efectivo esperado',
        'efectivo_contado' => 'Efectivo contado', 'diferencia' => 'Diferencia', 'base_siguiente' => 'Base siguiente', 'observaciones' => 'Observaciones',
        'abierto' => 'Abierta', 'tercero' => 'Tercero', 'cantidad' => 'Cantidad', 'precio_unitario' => 'Precio unitario', 'valor_unitario' => 'Valor unitario',
        'costo_unitario' => 'Costo unitario', 'serie' => 'Serie', 'marca' => 'Marca', 'modelo' => 'Modelo', 'resultado' => 'Resultado',
        'archivo' => 'Archivo', 'serie_modelo' => 'Serie', 'pais' => 'País', 'sitio_web' => 'Sitio web', 'forma_pago' => 'Forma de pago',
        'es_gasto' => 'Es gasto', 'proximo_mantenimiento' => 'Próximo mantenimiento', 'dias_proximo_mantenimiento' => 'Días para el próximo mantenimiento',
    ];

    private const DINERO = ['precio', 'precio_publico', 'precio_sugerido', 'precio_maximo', 'descuento', 'subtotal', 'total', 'iva', 'monto',
        'tarifa', 'base_inicial', 'ingresos', 'egresos', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'base_siguiente',
        'precio_unitario', 'valor_unitario', 'costo_unitario', 'otros_costos_cop', 'fijo_linea_cop'];

    public static function etiqueta(string $campo): string
    {
        return self::ETIQUETAS[$campo] ?? Str::ucfirst(str_replace('_', ' ', $campo));
    }

    public static function valor(string $campo, mixed $v): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (is_bool($v) || (in_array($campo, ['activo', 'anulado', 'abierto', 'es_gasto', 'iva_como_costo', 'actualizar_precios', 'es_servicio'], true) && in_array($v, [0, 1, '0', '1'], true))) {
            return $v ? 'Sí' : 'No';
        }
        if (is_array($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        if (in_array($campo, self::DINERO, true) && is_numeric($v)) {
            return Formato::pesos((float) $v);
        }
        if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $v)) {
            return Carbon::parse($v)->format(strlen($v) > 10 ? 'd/m/Y H:i' : 'd/m/Y');
        }
        if ($campo === 'estado') {
            return Models\OrdenServicio::ESTADOS[$v] ?? ucfirst(str_replace('_', ' ', (string) $v));
        }
        if ($campo === 'rol') {
            return Models\User::ROLES[$v] ?? (string) $v;
        }

        return (string) $v;
    }

    /** Ruta al registro (si existe pantalla para él). */
    public static function enlace(?string $modulo, ?int $id): ?string
    {
        if (! $id) {
            return null;
        }
        $rutas = ['producto' => 'productos.show', 'venta' => 'ventas.show', 'orden' => 'ordenes.show', 'importacion' => 'importaciones.show',
            'compra' => 'compras.show', 'cliente' => 'clientes.show', 'proveedor' => 'proveedores.show', 'maquina' => 'maquinas.show',
            'tecnico' => 'tecnicos.edit', 'usuario' => 'usuarios.edit'];

        return isset($rutas[$modulo]) && Route::has($rutas[$modulo]) ? route($rutas[$modulo], $id) : null;
    }
}
