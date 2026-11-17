<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CarteraController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\ExportacionController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\ImportacionController;
use App\Http\Controllers\MaquinaController;
use App\Http\Controllers\OrdenServicioController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\SistemaController;
use App\Http\Controllers\TecnicoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

// Público
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/consulta', [ConsultaController::class, 'form'])->name('consulta');
Route::post('/consulta', [ConsultaController::class, 'buscar'])->middleware('throttle:20,1')->name('consulta.buscar');

Route::middleware(['auth', 'rol:vendedor,tecnico'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/buscar/productos', [BusquedaController::class, 'productos'])->name('buscar.productos');
    Route::get('/buscar', [BusquedaController::class, 'global'])->name('buscar.global');
    Route::get('/notificaciones', [BusquedaController::class, 'notificaciones'])->name('notificaciones');
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');

    // Fotos (productos, máquinas y órdenes)
    Route::post('fotos/{tipo}/{id}', [FotoController::class, 'store'])->whereIn('tipo', ['producto', 'maquina', 'orden'])->whereNumber('id')->name('fotos.store');
    Route::get('fotos/{foto}/{tamano?}', [FotoController::class, 'ver'])->whereIn('tamano', ['min'])->name('fotos.ver');
    Route::delete('fotos/{foto}', [FotoController::class, 'destroy'])->name('fotos.destroy');

    // Exportaciones (cada conjunto valida su propio permiso: costos e importaciones solo admin)
    Route::get('exportar/{conjunto}/{formato}', [ExportacionController::class, 'listado'])->name('exportar')
        ->whereIn('formato', ['excel', 'pdf']);
    Route::get('ordenes/{orden}/pdf', [ExportacionController::class, 'orden'])->name('ordenes.pdf');

    // Inventario (consulta para todos)
    Route::get('productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('productos/{producto}', [ProductoController::class, 'show'])->whereNumber('producto')->name('productos.show');

    // Taller
    Route::resource('maquinas', MaquinaController::class)->except(['destroy']);
    Route::resource('ordenes', OrdenServicioController::class)->parameters(['ordenes' => 'orden'])->except(['destroy']);
    Route::post('ordenes/{orden}/estado', [OrdenServicioController::class, 'estado'])->name('ordenes.estado');
    Route::post('ordenes/{orden}/nota', [OrdenServicioController::class, 'nota'])->name('ordenes.nota');
    Route::post('ordenes/{orden}/repuestos', [OrdenServicioController::class, 'agregarRepuesto'])->name('ordenes.repuestos.store');
    Route::delete('ordenes/{orden}/repuestos/{repuesto}', [OrdenServicioController::class, 'quitarRepuesto'])->name('ordenes.repuestos.destroy');
    Route::post('ordenes/{orden}/trabajos', [OrdenServicioController::class, 'agregarTrabajo'])->name('ordenes.trabajos.store');
    Route::delete('ordenes/{orden}/trabajos/{trabajo}', [OrdenServicioController::class, 'quitarTrabajo'])->name('ordenes.trabajos.destroy');
    Route::post('ordenes/{orden}/pagos', [OrdenServicioController::class, 'pago'])->name('ordenes.pagos.store');
    Route::get('ordenes/{orden}/imprimir', [OrdenServicioController::class, 'imprimir'])->name('ordenes.imprimir');

    // Clientes (técnicos también registran clientes al recibir máquinas)
    Route::resource('clientes', ClienteController::class)->except(['destroy']);
});

Route::middleware(['auth', 'rol:vendedor'])->group(function () {
    Route::get('cartera', [CarteraController::class, 'index'])->name('cartera');
    Route::resource('ventas', VentaController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('ventas/{venta}/pagos', [VentaController::class, 'pago'])->name('ventas.pagos.store');
    Route::post('ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
    Route::get('ventas/{venta}/imprimir', [VentaController::class, 'imprimir'])->name('ventas.imprimir');
    Route::get('ventas/{venta}/pdf', [ExportacionController::class, 'venta'])->name('ventas.pdf');

    // Caja: ingresos, egresos y cierre diario
    Route::get('caja', [CajaController::class, 'index'])->name('caja.index');
    Route::post('caja', [CajaController::class, 'store'])->name('caja.store');
    Route::get('caja/cierre', [CajaController::class, 'cierre'])->name('caja.cierre');
    Route::post('caja/cierre', [CajaController::class, 'cerrar'])->name('caja.cerrar');
    Route::get('caja/cierres', [CajaController::class, 'cierres'])->name('caja.cierres');
    Route::post('caja/{movimiento}/anular', [CajaController::class, 'anular'])->name('caja.anular');
    Route::post('caja/conceptos', [CajaController::class, 'conceptos'])->name('caja.conceptos');
    Route::post('caja/cierres/{cierre}/reabrir', [CajaController::class, 'reabrir'])->name('caja.reabrir');
});

Route::middleware(['auth', 'rol:admin'])->group(function () {
    Route::get('productos/crear', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('productos/{producto}/editar', [ProductoController::class, 'edit'])->name('productos.edit');
    Route::put('productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::post('productos/{producto}/ajuste', [ProductoController::class, 'ajuste'])->name('productos.ajuste');

    Route::resource('proveedores', ProveedorController::class)->parameters(['proveedores' => 'proveedor'])->except(['show', 'destroy']);
    Route::resource('tecnicos', TecnicoController::class)->except(['show', 'destroy']);
    Route::resource('servicios', ServicioController::class)->except(['show', 'destroy']);

    Route::resource('compras', CompraController::class)->except(['destroy']);
    Route::post('compras/{compra}/items', [CompraController::class, 'agregarItem'])->name('compras.items.store');
    Route::delete('compras/{compra}/items/{item}', [CompraController::class, 'quitarItem'])->name('compras.items.destroy');
    Route::post('compras/{compra}/recibir', [CompraController::class, 'recibir'])->name('compras.recibir');
    Route::post('compras/{compra}/pagar', [CompraController::class, 'pagar'])->name('compras.pagar');
    Route::post('compras/{compra}/anular', [CompraController::class, 'anular'])->name('compras.anular');

    Route::resource('importaciones', ImportacionController::class)->parameters(['importaciones' => 'importacion'])->except(['destroy']);
    Route::post('importaciones/{importacion}/items', [ImportacionController::class, 'agregarItem'])->name('importaciones.items.store');
    Route::put('importaciones/{importacion}/items', [ImportacionController::class, 'actualizarItems'])->name('importaciones.items.update');
    Route::delete('importaciones/{importacion}/items/{item}', [ImportacionController::class, 'quitarItem'])->name('importaciones.items.destroy');
    Route::post('importaciones/{importacion}/pegar', [ImportacionController::class, 'pegar'])->name('importaciones.pegar');
    Route::post('importaciones/{importacion}/recibir', [ImportacionController::class, 'recibir'])->name('importaciones.recibir');
    Route::post('importaciones/{importacion}/anular', [ImportacionController::class, 'anular'])->name('importaciones.anular');

    Route::post('pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
    Route::get('respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
    Route::post('respaldos', [RespaldoController::class, 'crear'])->name('respaldos.crear');
    Route::post('respaldos/restaurar', [RespaldoController::class, 'restaurar'])->name('respaldos.restaurar');
    Route::get('respaldos/{nombre}', [RespaldoController::class, 'descargar'])->name('respaldos.descargar');
    Route::delete('respaldos/{nombre}', [RespaldoController::class, 'eliminar'])->name('respaldos.eliminar');
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes');
    Route::get('reportes/diario', [ReporteController::class, 'diario'])->name('reportes.diario');
    Route::get('reportes/operaciones', [ReporteController::class, 'operaciones'])->name('reportes.operaciones');
    Route::get('sistema', [SistemaController::class, 'index'])->name('sistema');
    Route::post('sistema/buscar', [SistemaController::class, 'buscar'])->name('sistema.buscar');
    Route::post('sistema/actualizar', [SistemaController::class, 'actualizar'])->name('sistema.actualizar');
    Route::get('sistema/registro', [SistemaController::class, 'registro'])->name('sistema.registro');

    Route::get('eventos', [EventoController::class, 'index'])->name('eventos.index');
    Route::get('eventos/{evento}', [EventoController::class, 'show'])->whereNumber('evento')->name('eventos.show');
    Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion');
    Route::put('configuracion', [ConfiguracionController::class, 'guardar'])->name('configuracion.guardar');
    Route::put('configuracion/listas', [ConfiguracionController::class, 'listas'])->name('configuracion.listas');
    Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy']);
});
