<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Tecnico;
use App\Models\User;
use App\Services\OrdenServicioService;
use App\Services\VentaService;
use Illuminate\Database\Seeder;

/** Datos de demostración (clientes, técnico, máquinas, una venta y órdenes). php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $lista = fn (string $c) => ListaPrecio::where('codigo', $c)->value('id');
        auth()->login(User::where('rol', 'admin')->first());

        $userTec = User::updateOrCreate(['email' => 'tecnico@ricambio.test'], [
            'name' => 'Carlos Ramírez', 'password' => 'Tecnico2026!', 'rol' => 'tecnico',
        ]);
        $tecnico = Tecnico::updateOrCreate(['nombre' => 'Carlos Ramírez'], [
            'user_id' => $userTec->id, 'telefono' => '300 000 0001', 'especialidad' => 'Espresso tradicional y molinos', 'comision_pct' => 30,
        ]);

        $clientes = [
            ['empresa', 'NIT', '900111222-3', 'Café de la Plaza S.A.S.', 'Laura Gómez', '310 000 0001', 'Pereira', 'CLIENTE'],
            ['tecnico', 'CC', '10123456', 'Andrés Técnico Independiente', null, '311 000 0002', 'Dosquebradas', 'TECNICO'],
            ['distribuidor', 'NIT', '901333444-5', 'Repuestos Eje Cafetero Ltda.', 'Mario Ruiz', '312 000 0003', 'Manizales', 'DISTRIBUIDOR'],
            ['usuario_final', 'CC', '42000111', 'María Fernanda López', null, '313 000 0004', 'Pereira', 'PUBLICO'],
        ];
        foreach ($clientes as [$tipo, $td, $doc, $nombre, $contacto, $tel, $ciudad, $l]) {
            Cliente::updateOrCreate(['documento' => $doc], [
                'tipo' => $tipo, 'tipo_documento' => $td, 'nombre' => $nombre, 'contacto' => $contacto,
                'telefono' => $tel, 'ciudad' => $ciudad, 'lista_precio_id' => $lista($l),
            ]);
        }

        $plaza = Cliente::where('documento', '900111222-3')->first();
        $m1 = Maquina::firstOrCreate(['serie' => 'M39-2018-0042'], [
            'cliente_id' => $plaza->id, 'tipo' => 'espresso', 'marca' => 'La Cimbali', 'modelo' => 'M39 Dosatron',
            'grupos' => 2, 'voltaje' => '220V', 'ubicacion' => 'Sede centro',
        ]);
        Maquina::firstOrCreate(['serie' => 'F64-77812'], [
            'cliente_id' => $plaza->id, 'tipo' => 'molino', 'marca' => 'Fiorenzato', 'modelo' => 'F64 EVO',
            'voltaje' => '220V', 'ubicacion' => 'Sede centro',
        ]);

        if ($m1->ordenes()->exists()) {
            return;
        }

        $svc = app(OrdenServicioService::class);
        $orden = $svc->crear($m1, [
            'tecnico_id' => $tecnico->id, 'tipo' => 'correctivo', 'prioridad' => 'alta',
            'fecha_ingreso' => now()->subDays(3)->toDateString(), 'fecha_estimada' => now()->addDays(2)->toDateString(),
            'falla_reportada' => 'El grupo 2 gotea por el portafiltro y la caldera no llega a presión.',
            'accesorios_recibidos' => '2 portafiltros dobles',
        ]);
        $svc->cambiarEstado($orden, 'diagnostico', 'Junta de portafiltro cristalizada y resistencia con baja resistencia óhmica.');
        $orden->update(['diagnostico' => 'Junta portafiltro grupo 2 vencida; resistencia 3000 W abierta en una espira.']);
        $svc->agregarTrabajo($orden, ['servicio_id' => Servicio::where('nombre', 'like', 'Cambio de empaques%')->value('id'), 'descripcion' => '']);
        $svc->agregarTrabajo($orden, ['servicio_id' => Servicio::where('nombre', 'Cambio de resistencia')->value('id'), 'descripcion' => '']);
        $svc->agregarRepuesto($orden, Producto::where('codigo', '400615')->first(), 1);
        $svc->agregarRepuesto($orden, Producto::where('codigo', '516528')->first(), 2);
        $svc->cambiarEstado($orden, 'en_reparacion');
        $svc->registrarPago($orden, 100000, 'transferencia', 'Abono inicial');

        $ventas = app(VentaService::class);
        $venta = $ventas->crear(Cliente::where('documento', '10123456')->first(), [
            ['producto_id' => Producto::where('codigo', '617160/22')->value('id'), 'cantidad' => 1],
            ['producto_id' => Producto::where('codigo', '524769')->value('id'), 'cantidad' => 10],
        ]);
        $ventas->registrarPago($venta, $venta->total, 'efectivo');

        auth()->logout();
    }
}
