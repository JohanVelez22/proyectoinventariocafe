@php $nueva = ! $maquina->exists; @endphp
<x-layouts.app :titulo="$nueva ? 'Registrar máquina' : 'Editar máquina'">
    <form method="POST" action="{{ $nueva ? route('maquinas.store') : route('maquinas.update', $maquina) }}" class="card space-y-4 p-5">
        @csrf @unless ($nueva) @method('PUT') @endunless
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-3"><label>Cliente (propietario) *</label>
                <select name="cliente_id" class="input" required>
                    <option value="">Seleccione…</option>
                    @foreach ($clientes as $c)<option value="{{ $c->id }}" @selected(old('cliente_id', $maquina->cliente_id ?? request('cliente_id')) == $c->id)>{{ $c->nombre }}{{ $c->documento && $c->documento !== '222222222222' ? ' · '.$c->documento : '' }}</option>@endforeach
                </select>
                <a href="{{ route('clientes.create', ['volver' => route('maquinas.create', [], false)]) }}" class="link mt-1 inline-block text-xs">+ Cliente nuevo</a></div>
            <div><label>Tipo *</label><select name="tipo" class="input">@foreach (\App\Models\Maquina::TIPOS as $k => $v)<option value="{{ $k }}" @selected(old('tipo', $maquina->tipo) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Marca *</label><input name="marca" value="{{ old('marca', $maquina->marca) }}" class="input" list="marcas" required>
                <datalist id="marcas">@foreach (['La Cimbali', 'Faema', 'Nuova Simonelli', 'Astoria', 'Rancilio', 'La Marzocco', 'Wega', 'Gaggia', 'Saeco', 'Jura', 'Fiorenzato', 'Mazzer', 'Anfim', 'Eureka', 'Casadio', 'Expobar', 'La San Marco', 'Brasilia', 'Quamar', 'Macap'] as $mk)<option value="{{ $mk }}">@endforeach</datalist></div>
            <div><label>Modelo</label><input name="modelo" value="{{ old('modelo', $maquina->modelo) }}" class="input"></div>
            <div><label>Serie</label><input name="serie" value="{{ old('serie', $maquina->serie) }}" class="input font-mono"></div>
            <div><label>Grupos</label><input type="number" min="0" max="6" name="grupos" value="{{ old('grupos', $maquina->grupos) }}" class="input"></div>
            <div><label>Voltaje</label><select name="voltaje" class="input"><option value="">Sin especificar</option>@foreach (['110V', '220V', '220V trifásica'] as $v)<option @selected(old('voltaje', $maquina->voltaje) === $v)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Fecha de compra</label><input type="date" name="fecha_compra" value="{{ old('fecha_compra', $maquina->fecha_compra?->toDateString()) }}" class="input"></div>
            <div class="sm:col-span-2"><label>Ubicación / sede</label><input name="ubicacion" value="{{ old('ubicacion', $maquina->ubicacion) }}" class="input"></div>
            <div><label>Próximo mantenimiento</label><input type="date" name="proximo_mantenimiento" value="{{ old('proximo_mantenimiento', $maquina->proximo_mantenimiento?->toDateString()) }}" class="input"></div>
        </div>
        <div><label>Notas</label><textarea name="notas" rows="2" class="input">{{ old('notas', $maquina->notas) }}</textarea></div>
        <div class="flex flex-wrap items-center gap-3">
            <button class="btn-primary">Guardar</button>
            @if ($nueva)<button name="crear_orden" value="1" class="btn-dark">Guardar y recibir en taller</button>@endif
            <a href="{{ $nueva ? route('maquinas.index') : route('maquinas.show', $maquina) }}" class="btn-light">Cancelar</a>
        </div>
    </form>
</x-layouts.app>
