<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\ConceptoCaja;
use App\Models\Configuracion;
use App\Models\Importacion;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\User;
use App\Services\ImportacionService;
use App\Support\Auditoria;
use App\Support\Consecutivo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Auditoria::sinRegistro(fn () => $this->cargar());
    }

    private function cargar(): void
    {
        Configuracion::guardar(Configuracion::DEFAULTS);

        foreach ([
            ['PUBLICO', 'Usuario final (público)', 0, 30, 1],
            ['CLIENTE', 'Cliente frecuente / empresa', -8, 25, 2],
            ['TECNICO', 'Técnico', -15, 20, 3],
            ['DISTRIBUIDOR', 'Distribuidor / proveedor', -25, 12, 4],
        ] as [$codigo, $nombre, $ajuste, $margen, $orden]) {
            ListaPrecio::updateOrCreate(['codigo' => $codigo], [
                'nombre' => $nombre, 'ajuste_pct' => $ajuste, 'margen_minimo_pct' => $margen, 'orden' => $orden,
            ]);
        }

        // Conceptos de caja: los del sistema (ventas, taller, compras) y los de uso diario
        foreach (array_keys(ConceptoCaja::SISTEMA) as $clave) {
            ConceptoCaja::porClave($clave);
        }
        foreach ([
            ['Otro ingreso', 'ingreso', false], ['Aporte de socios', 'ingreso', false], ['Préstamo recibido', 'ingreso', false],
            ['Arriendo', 'egreso', true], ['Servicios públicos', 'egreso', true], ['Nómina y honorarios', 'egreso', true],
            ['Transporte y envíos', 'egreso', true], ['Impuestos y trámites', 'egreso', true], ['Papelería y aseo', 'egreso', true],
            ['Mantenimiento del local', 'egreso', true], ['Publicidad', 'egreso', true], ['Otros gastos', 'egreso', true],
            ['Pago de importación', 'egreso', false], ['Retiro de socios', 'egreso', false],
        ] as [$nombre, $tipo, $gasto]) {
            ConceptoCaja::firstOrCreate(['nombre' => $nombre, 'tipo' => $tipo], ['es_gasto' => $gasto]);
        }

        // Usuario administrador inicial. Cambie la contraseña al primer ingreso (Usuarios → Editar).
        $admin = User::updateOrCreate(['email' => 'admin@ricambio.test'], [
            'name' => 'Administrador', 'password' => 'Ricambio2026!', 'rol' => 'admin', 'activo' => true,
        ]);

        foreach ([
            ['Mantenimiento preventivo espresso (1 grupo)', 120000, 90],
            ['Mantenimiento preventivo espresso (2 grupos)', 180000, 90],
            ['Mantenimiento preventivo espresso (3 grupos)', 240000, 90],
            ['Descalcificación de caldera', 150000, 180],
            ['Cambio de empaques de grupo', 40000, null],
            ['Cambio de resistencia', 80000, null],
            ['Cambio de electroválvula', 60000, null],
            ['Revisión de bomba / motor', 70000, null],
            ['Calibración de molino y cambio de muelas', 90000, 180],
            ['Diagnóstico', 50000, null],
            ['Instalación de máquina', 150000, null],
            ['Visita técnica a domicilio', 60000, null],
        ] as [$nombre, $tarifa, $dias]) {
            Servicio::updateOrCreate(['nombre' => $nombre], ['tarifa' => $tarifa, 'dias_proximo_mantenimiento' => $dias]);
        }

        // Cliente genérico para ventas de mostrador (consumidor final, documento 222222222222 como exige la DIAN)
        Cliente::updateOrCreate(['documento' => '222222222222'], [
            'tipo' => 'usuario_final', 'tipo_documento' => 'CC', 'nombre' => 'Consumidor final (mostrador)',
            'lista_precio_id' => ListaPrecio::where('codigo', 'PUBLICO')->value('id'),
        ]);

        $proveedor = Proveedor::updateOrCreate(['nombre' => 'Nuova Ricambi S.r.l.'], [
            'tipo' => 'internacional', 'documento' => 'IT 02866540962', 'pais' => 'Italia', 'ciudad' => 'Carugate (Milano)',
            'moneda' => 'EUR', 'telefono' => '+39 02 9253205', 'email' => 'info@nuovaricambi.net',
            'sitio_web' => 'https://www.nuovaricambi.net', 'notas' => 'Pago anticipado. Envío DHL Express, término DAP.',
        ]);

        $this->importarFactura8724($proveedor, $admin);
    }

    /** Carga la factura 8724 (28/08/2026) como la primera importación y la recibe en el inventario. */
    private function importarFactura8724(Proveedor $proveedor, User $admin): void
    {
        if (Importacion::where('factura_proveedor', '8724')->exists()) {
            return;
        }
        $lineas = json_decode(file_get_contents(database_path('data/factura_8724_nuova_ricambi.json')), true);
        // Hojas 3 y 4 del Excel: costeo manual de 35 referencias de esta misma factura. De allí salen el peso,
        // los factores por línea, la "posible venta" y el "máximo". El precio en euros SIEMPRE es el de la factura
        // (el Excel tiene 2 errores de digitación: 401390 y 502140, ver docs/ANALISIS.md).
        $excel = collect(json_decode(file_get_contents(database_path('data/excel_8724_hojas3y4.json')), true))->keyBy('codigo');

        auth()->login($admin);
        DB::transaction(function () use ($lineas, $excel, $proveedor, $admin) {
            $imp = Importacion::create([
                'numero' => Consecutivo::siguiente('importacion'),
                'proveedor_id' => $proveedor->id,
                'factura_proveedor' => '8724',
                'fecha' => '2026-08-28',
                'moneda' => 'EUR',
                'trm' => 3800,
                'arancel_pct' => 10,
                'iva_pct' => 19,
                'iva_como_costo' => true,
                'metodo_flete' => 'prorrateo_valor',
                'flete_moneda' => 1150,
                'peso_neto_kg' => 79.505,
                'notas' => 'Factura 8724 Nuova Ricambi — 263 referencias, total documento 5.585,05 EUR (4.435,05 mercancía + 1.150,00 transporte). Pallet, 97 kg brutos. Flete prorrateado por valor (solo 35 referencias tienen peso en el Excel). Peso, factores, posible venta y máximo de esas 35 vienen de las hojas 3-4 del Excel.',
                'user_id' => $admin->id,
            ]);

            foreach ($lineas as $l) {
                $categoria = Categoria::firstOrCreate(['nombre' => $l['categoria']]);
                $producto = Producto::firstOrCreate(['codigo' => $l['codigo']], [
                    'descripcion' => $l['descripcion'],
                    'categoria_id' => $categoria->id,
                    'proveedor_id' => $proveedor->id,
                    'unidad' => $l['uom'] === 'MT' ? 'MT' : 'UND',
                    'hs_code' => $l['hs'],
                    'origen' => $l['origen'],
                    'marca_compatible' => self::marcaCompatible($l['descripcion']),
                    // Mínimo inicial: piezas de alta rotación (compradas por 10+) avisan con 3; las demás al agotarse
                    'stock_minimo' => $l['cantidad'] >= 10 ? 3 : 0,
                ]);
                $x = $excel->get($l['codigo']);
                $imp->items()->create([
                    'producto_id' => $producto->id,
                    'codigo' => $l['codigo'],
                    'descripcion' => $l['descripcion'],
                    'cantidad' => $l['cantidad'],
                    'precio_moneda' => $l['precio_eur'],
                    'peso_g' => $x['peso_g'] ?? null,
                    'factor_ganancia' => $x['factor_ganancia'] ?? null,
                    'factor_gastos' => $x['factor_gastos'] ?? null,
                    'precio_sugerido' => $x['posible_venta'] ?? null,
                    'precio_maximo' => $x['maximo'] ?? null,
                ]);
            }

            app(ImportacionService::class)->recibir($imp);
        });
        auth()->logout();
    }

    private static function marcaCompatible(string $d): ?string
    {
        $marcas = ['CIMBALI', 'ASTORIA', 'NUOVA SIM', 'SAN MARCO', 'FAEMA', 'GAGGIA', 'WEGA', 'BRASILIA', 'CASADIO',
            'FIORENZATO', 'MAZZER', 'ANFIM', 'MACAP', 'COMPAK', 'QUAMAR', 'EUREKA', 'ROYAL', 'BFC', 'EUROPICCOLA', 'E61', 'OBEL'];
        $hallazgos = array_filter($marcas, fn ($m) => str_contains(strtoupper($d), $m));

        return $hallazgos ? ucwords(strtolower(implode(', ', $hallazgos))) : null;
    }
}
