@props(['estado'])
@php
    $c = [
        'recibida' => 'bg-slate-100 text-slate-700',
        'diagnostico' => 'bg-sky-100 text-sky-800',
        'cotizada' => 'bg-indigo-100 text-indigo-800',
        'aprobada' => 'bg-violet-100 text-violet-800',
        'en_reparacion' => 'bg-amber-100 text-amber-800',
        'esperando_repuesto' => 'bg-orange-100 text-orange-800',
        'lista' => 'bg-emerald-100 text-emerald-800',
        'entregada' => 'bg-crema-200 text-espresso-700',
        'cancelada' => 'bg-red-100 text-red-700',
        'borrador' => 'bg-amber-100 text-amber-800',
        'recibida_imp' => 'bg-emerald-100 text-emerald-800',
        'activa' => 'bg-emerald-100 text-emerald-800',
        'anulada' => 'bg-red-100 text-red-700',
    ][$estado] ?? 'bg-slate-100 text-slate-700';
    // 'recibida_imp' es la variante verde de "Recibida" para compras e importaciones (en el taller "recibida" es gris)
    $t = ['recibida_imp' => 'Recibida', 'activa' => 'Activa', 'anulada' => 'Anulada', 'borrador' => 'Borrador'][$estado]
        ?? \App\Models\OrdenServicio::ESTADOS[$estado] ?? ucfirst(str_replace('_', ' ', $estado));
@endphp
<span {{ $attributes->merge(['class' => "badge $c"]) }}>{{ $t }}</span>
