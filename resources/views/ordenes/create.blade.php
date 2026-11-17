<x-layouts.app titulo="Recibir máquina · nueva orden">
    @if (! $maquina && $maquinas->isEmpty())
        <div class="card p-6 text-center">
            <p>Primero registre la máquina del cliente.</p>
            <a href="{{ route('maquinas.create') }}" class="btn-primary mt-3">Registrar máquina</a>
        </div>
    @else
        <form method="POST" action="{{ route('ordenes.store') }}" class="space-y-6">
            @csrf
            <section class="card p-5">
                <h2 class="card-t mb-4">Máquina</h2>
                @if ($maquina)
                    <input type="hidden" name="maquina_id" value="{{ $maquina->id }}">
                    <p class="text-lg font-semibold">{{ $maquina->marca }} {{ $maquina->modelo }} <span class="text-sm font-normal text-espresso-600">{{ $maquina->tipo_nombre }}{{ $maquina->serie ? ' · S/N '.$maquina->serie : '' }}</span></p>
                    <p class="text-sm">Cliente: <b>{{ $maquina->cliente->nombre }}</b> · {{ $maquina->cliente->listaPrecio?->nombre }}</p>
                @else
                    <select name="maquina_id" class="input" required>
                        <option value="">Seleccione la máquina…</option>
                        @foreach ($maquinas as $m)<option value="{{ $m->id }}" @selected(old('maquina_id') == $m->id)>{{ $m->marca }} {{ $m->modelo }}{{ $m->serie ? ' · '.$m->serie : '' }} — {{ $m->cliente->nombre }}</option>@endforeach
                    </select>
                    <p class="mt-2 text-sm">¿Máquina nueva? <a href="{{ route('maquinas.create') }}" class="link">Regístrela aquí</a> (cliente nuevo: <a href="{{ route('clientes.create', ['volver' => route('maquinas.create', [], false)]) }}" class="link">créelo primero</a>).</p>
                @endif
            </section>
            <section class="card p-5">
                <h2 class="card-t mb-4">Recepción</h2>
                <div class="grid gap-4 sm:grid-cols-4">
                    <div><label>Tipo de servicio</label><select name="tipo" class="input">@foreach (\App\Models\OrdenServicio::TIPOS as $k => $v)<option value="{{ $k }}" @selected(old('tipo') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label>Prioridad</label><select name="prioridad" class="input"><option value="normal">Normal</option><option value="alta" @selected(old('prioridad') === 'alta')>Alta</option><option value="baja" @selected(old('prioridad') === 'baja')>Baja</option></select></div>
                    <div><label>Fecha de ingreso</label><input type="date" name="fecha_ingreso" value="{{ old('fecha_ingreso', now()->toDateString()) }}" class="input" required></div>
                    <div><label>Entrega estimada</label><input type="date" name="fecha_estimada" value="{{ old('fecha_estimada') }}" class="input"></div>
                    <div class="sm:col-span-2"><label>Técnico asignado</label><select name="tecnico_id" class="input"><option value="">Sin asignar</option>@foreach ($tecnicos as $t)<option value="{{ $t->id }}" @selected(old('tecnico_id') == $t->id)>{{ $t->nombre }}</option>@endforeach</select></div>
                    <div class="sm:col-span-4"><label>Falla reportada por el cliente *</label><textarea name="falla_reportada" rows="3" class="input" required>{{ old('falla_reportada') }}</textarea></div>
                    <div class="sm:col-span-4"><label>Accesorios recibidos</label><input name="accesorios_recibidos" value="{{ old('accesorios_recibidos') }}" class="input" placeholder="Portafiltros, mangueras, jarras…"></div>
                </div>
            </section>
            <div class="acciones-form"><a href="{{ route('ordenes.index') }}" class="btn-light">Cancelar</a><button class="btn-primary">Crear orden</button></div>
        </form>
    @endif
</x-layouts.app>
