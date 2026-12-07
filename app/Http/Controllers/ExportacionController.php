<?php

namespace App\Http\Controllers;

use App\Exports\TablaExport;
use App\Models\OrdenServicio;
use App\Models\Venta;
use App\Services\ReporteDatos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ExportacionController extends Controller
{
    /** /exportar/{conjunto}/{formato}?filtros… → .xlsx o .pdf con lo que el usuario ve en pantalla. */
    public function __construct()
    {
        // Las exportaciones grandes (inventario completo en PDF) superan los 128 MB por defecto de PHP
        ini_set('memory_limit', '512M');
        // En las pruebas todo corre en un solo proceso: el límite (que en Windows cuenta tiempo real) cortaría la suite
        if (! app()->runningUnitTests()) {
            set_time_limit(120);
        }
    }

    public function listado(Request $request, string $conjunto, string $formato, ReporteDatos $datos)
    {
        abort_unless(in_array($formato, ['excel', 'pdf'], true), 404);
        $d = $datos->armar($conjunto, $request);
        $nombre = Str::slug($d['titulo']).'_'.now()->format('Y-m-d');

        if ($formato === 'excel') {
            return Excel::download(new TablaExport($d), "$nombre.xlsx");
        }

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.tabla', ['d' => $d])
            ->setPaper('letter', ($d['horizontal'] ?? false) ? 'landscape' : 'portrait')
            ->download("$nombre.pdf");
    }

    public function venta(Venta $venta)
    {
        $venta->load('cliente', 'items.producto', 'pagos', 'listaPrecio');

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.venta', compact('venta'))->setPaper('letter')->download("remision_{$venta->numero}.pdf");
    }

    public function orden(OrdenServicio $orden)
    {
        $orden->load('cliente', 'maquina', 'tecnico', 'trabajos', 'repuestos', 'pagos');

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans'])->loadView('pdf.orden', compact('orden'))->setPaper('letter')->download("orden_{$orden->numero}.pdf");
    }
}
