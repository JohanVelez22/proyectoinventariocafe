<x-layouts.app titulo="Respaldos">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-h">
                <h2 class="card-t">Copias guardadas</h2>
                <form method="POST" action="{{ route('respaldos.crear') }}">@csrf<button class="btn-primary btn-sm"><x-icono n="respaldo" class="size-4" /> Crear respaldo ahora</button></form>
            </div>
            <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Respaldo</th><th>Contenido</th><th class="num">Tamaño</th><th class="num">Acciones</th></tr></thead>
                <tbody>
                @forelse ($respaldos as $r)
                    <tr>
                        <td class="whitespace-nowrap"><p class="font-medium">{{ date('d/m/Y H:i', $r['fecha']) }}</p><p class="max-w-56 truncate font-mono text-[11px] text-espresso-600" title="{{ $r['nombre'] }}">{{ $r['nombre'] }}</p></td>
                        <td class="text-xs">@if (str_ends_with($r['nombre'], '.zip'))Base de datos + {{ \App\Support\Formato::cuenta((int) $r['fotos'], 'foto', 'fotos') }}@else Solo base de datos @endif</td>
                        <td class="num">{{ number_format($r['tamano'] / 1048576, 2, ',', '.') }} MB</td>
                        <td class="num">
                            <div class="inline-flex gap-1.5">
                                <a href="{{ route('respaldos.descargar', $r['nombre']) }}" class="btn-light btn-sm" title="Descargar"><x-icono n="descargar" class="size-4" /><span class="hidden xl:inline">Descargar</span></a>
                                @if ($r['restaurable'])
                                    <form method="POST" action="{{ route('respaldos.restaurar') }}" data-confirmar="Toda la información actual se reemplazará por la de este respaldo. Antes se guarda una copia del estado actual." data-titulo="¿Restaurar este respaldo?" data-peligro>
                                        @csrf<input type="hidden" name="nombre" value="{{ $r['nombre'] }}"><button class="btn-light btn-sm">Restaurar</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('respaldos.eliminar', $r['nombre']) }}" data-confirmar="El archivo se borrará del servidor." data-titulo="¿Eliminar respaldo?" data-peligro>
                                    @csrf @method('DELETE')<button class="btn-icon" title="Eliminar" aria-label="Eliminar"><x-icono n="x" class="size-4" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-espresso-600">Aún no hay respaldos.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card p-5 text-sm">
                <h2 class="card-t">Cómo funciona</h2>
                <ul class="mt-3 space-y-2 text-espresso-700">
                    <li>• Cada respaldo es un <b>.zip con la base de datos y todas las fotos</b>.</li>
                    <li>• Se crea un respaldo automático todos los días a las 11:00 p. m. (requiere la tarea programada del servidor: <span class="font-mono text-xs">php artisan schedule:work</span>).</li>
                    <li>• Se conservan las últimas {{ $maximo }} copias; las más antiguas se borran solas.</li>
                    <li>• Descargue una copia cada semana y guárdela fuera del computador (USB o nube).</li>
                    <li>• Antes de restaurar, el sistema guarda una copia del estado actual.</li>
                </ul>
            </section>
            @if ($sqlite)
                <form method="POST" action="{{ route('respaldos.restaurar') }}" enctype="multipart/form-data" class="card space-y-3 p-5"
                      data-confirmar="Toda la información actual se reemplazará por la del archivo. Antes se guarda una copia del estado actual." data-titulo="¿Restaurar desde archivo?" data-peligro>
                    @csrf
                    <h2 class="card-t">Restaurar desde un archivo</h2>
                    <label class="flex min-h-[42px] cursor-pointer items-center gap-3 rounded-xl border border-dashed border-crema-300 px-4 py-2 text-sm font-normal hover:border-cobre-500/60" x-data="{ nombre: '' }">
                        <x-icono n="respaldo" class="size-5 shrink-0 text-cobre-600" />
                        <span class="min-w-0 truncate" x-text="nombre || 'Elegir respaldo (.zip o .sqlite)'"></span>
                        <input type="file" name="archivo" accept=".zip,.sqlite" required class="sr-only" @change="nombre = $event.target.files[0]?.name || ''">
                    </label>
                    <button class="btn-danger w-full">Restaurar</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
