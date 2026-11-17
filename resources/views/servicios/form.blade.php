@php $nuevo = ! $servicio->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo servicio' : $servicio->nombre">
    <form method="POST" action="{{ $nuevo ? route('servicios.store') : route('servicios.update', $servicio) }}" class="card max-w-2xl space-y-4 p-5">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <div><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $servicio->nombre) }}" class="input" required></div>
        <div><label>Descripción</label><textarea name="descripcion" rows="2" class="input">{{ old('descripcion', $servicio->descripcion) }}</textarea></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label>Tarifa (COP) *</label><input data-pesos type="text" inputmode="decimal" name="tarifa" value="{{ old('tarifa', $servicio->tarifa + 0) }}" class="input" required></div>
            <div><label>Programar preventivo a los (días)</label><input type="number" min="1" name="dias_proximo_mantenimiento" value="{{ old('dias_proximo_mantenimiento', $servicio->dias_proximo_mantenimiento) }}" class="input"><p class="mt-1 text-xs text-espresso-600">Al entregar, la máquina queda con la fecha del próximo mantenimiento.</p></div>
        </div>
        <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $servicio->activo ?? true))> Activo</label>
        <div class="acciones-form"><a href="{{ route('servicios.index') }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
