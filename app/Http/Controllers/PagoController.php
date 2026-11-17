<?php

namespace App\Http\Controllers;

use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Services\OrdenServicioService;
use App\Support\Formato;
use Illuminate\Http\Request;

class PagoController extends Controller
{
    /** Anula un pago mal registrado (solo administrador). El saldo se recalcula solo. */
    public function anular(Request $request, Pago $pago, OrdenServicioService $ordenes)
    {
        $d = $request->validate(['motivo' => 'required|string|max:255']);
        abort_if($pago->anulado, 422, 'El pago ya está anulado.');

        $pago->update(['anulado' => true, 'referencia' => trim(($pago->referencia ? $pago->referencia.' · ' : '').'ANULADO: '.$d['motivo'])]);
        if ($pago->pagable instanceof OrdenServicio) {
            $ordenes->evento($pago->pagable, 'pago', 'Abono de '.Formato::pesos($pago->monto).' anulado. Motivo: '.$d['motivo']);
        }

        return back()->with('ok', 'Pago anulado.');
    }
}
