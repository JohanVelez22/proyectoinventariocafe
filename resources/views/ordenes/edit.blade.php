<x-layouts.app :titulo="'Editar '.$orden->numero">
    <form method="POST" action="{{ route('ordenes.update', $orden) }}" class="card space-y-4 p-5">
        @csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-4">
            <div><label>Tipo</label><select name="tipo" class="input">@foreach (\App\Models\OrdenServicio::TIPOS as $k => $v)<option value="{{ $k }}" @selected(old('tipo', $orden->tipo) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Prioridad</label><select name="prioridad" class="input">@foreach (['baja' => 'Baja', 'normal' => 'Normal', 'alta' => 'Alta'] as $k => $v)<option value="{{ $k }}" @selected(old('prioridad', $orden->prioridad) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Técnico</label><select name="tecnico_id" class="input"><option value="">Sin asignar</option>@foreach ($tecnicos as $t)<option value="{{ $t->id }}" @selected(old('tecnico_id', $orden->tecnico_id) == $t->id)>{{ $t->nombre }}</option>@endforeach</select></div>
            <div><label>Entrega estimada</label><input type="date" name="fecha_estimada" value="{{ old('fecha_estimada', $orden->fecha_estimada?->toDateString()) }}" class="input"></div>
        </div>
        <div><label>Falla reportada</label><textarea name="falla_reportada" rows="2" class="input" required>{{ old('falla_reportada', $orden->falla_reportada) }}</textarea></div>
        <div><label>Accesorios recibidos</label><input name="accesorios_recibidos" value="{{ old('accesorios_recibidos', $orden->accesorios_recibidos) }}" class="input"></div>
        <div><label>Diagnóstico técnico</label><textarea name="diagnostico" rows="3" class="input">{{ old('diagnostico', $orden->diagnostico) }}</textarea></div>
        <div><label>Trabajo realizado</label><textarea name="trabajo_realizado" rows="3" class="input">{{ old('trabajo_realizado', $orden->trabajo_realizado) }}</textarea></div>
        <div><label>Recomendaciones al cliente</label><textarea name="recomendaciones" rows="2" class="input" placeholder="Usar agua filtrada, descalcificar cada 6 meses…">{{ old('recomendaciones', $orden->recomendaciones) }}</textarea></div>
        <div class="grid gap-4 sm:grid-cols-4">
            <div><label>Descuento (COP)</label><input data-pesos type="text" inputmode="decimal" name="descuento" value="{{ old('descuento', $orden->descuento + 0) }}" class="input"></div>
            <div><label>Días de garantía</label><input type="number" min="0" max="365" name="garantia_dias" value="{{ old('garantia_dias', $orden->garantia_dias) }}" class="input"></div>
        </div>
        <div class="acciones-form"><a href="{{ route('ordenes.show', $orden) }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
