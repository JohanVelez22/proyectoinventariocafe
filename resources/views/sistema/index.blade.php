<x-layouts.app titulo="Sistema y actualizaciones">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <h2 class="card-t">Versión instalada</h2>
            <dl class="dato mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                <div class="col-span-2"><dt>Versión</dt><dd class="font-mono">{{ $version['commit'] ?? 'Sin control de versiones' }}</dd></div>
                @if ($version['commit'])
                    <div class="col-span-2"><dt>Último cambio</dt><dd>{{ $version['mensaje'] }}</dd></div>
                    <div><dt>Fecha</dt><dd>{{ \Illuminate\Support\Carbon::parse($version['fecha'])->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>Rama</dt><dd class="font-mono">{{ $version['rama'] }}</dd></div>
                    <div class="col-span-2"><dt>Repositorio</dt><dd class="truncate">{{ $version['remoto'] ?? 'Sin conectar a GitHub' }}</dd></div>
                @endif
                <div><dt>PHP</dt><dd>{{ $php }}</dd></div>
                <div><dt>Laravel</dt><dd>{{ $laravel }}</dd></div>
            </dl>
            @if ($version['cambios_locales'] ?? false)
                <p class="mt-4 rounded-xl bg-amber-500/10 px-3 py-2 text-sm text-amber-800">Hay archivos modificados en este equipo: la actualización automática no se ejecutará para no perderlos.</p>
            @endif
        </section>

        <section class="card lg:col-span-2" x-data="{ texto: @js($registro), activo: false,
                async refrescar() { const r = await fetch('{{ route('sistema.registro') }}'); this.texto = (await r.json()).texto; this.$nextTick(() => this.$refs.log.scrollTop = 1e9);
                    this.activo = this.texto && ! /✔|✖/.test(this.texto); } }"
                 x-init="refrescar(); setInterval(() => activo && refrescar(), 2000)">
            <div class="card-h">
                <h2 class="card-t">Actualizar desde GitHub</h2>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('sistema.buscar') }}">@csrf<button class="btn-light btn-sm"><x-icono n="buscar" class="size-4" /> Buscar actualizaciones</button></form>
                    <form method="POST" action="{{ route('sistema.actualizar') }}" data-titulo="¿Actualizar el sistema ahora?"
                          data-confirmar="Primero se crea un respaldo completo. Durante 1 a 5 minutos el sistema puede responder lento; evite registrar ventas mientras tanto.">
                        @csrf<button class="btn-primary btn-sm" @click="activo = true" @disabled(! ($version['remoto'] ?? null))><x-icono n="actualizar" class="size-4" /> Actualizar ahora</button>
                    </form>
                </div>
            </div>
            <div class="space-y-4 p-5">
                @if (session('pendientes'))
                    <div><p class="kpi-l mb-2">Cambios que se instalarán</p>
                        <ul class="space-y-1 text-sm">@foreach (session('pendientes') as $c)<li class="font-mono text-xs">{{ $c }}</li>@endforeach</ul></div>
                @endif
                <div>
                    <p class="kpi-l mb-2 flex items-center gap-2">Registro de la última actualización <span x-show="activo" x-cloak class="badge bg-amber-100 text-amber-800">En curso…</span></p>
                    <pre x-ref="log" class="max-h-72 min-h-32 overflow-auto rounded-xl border border-crema-200 bg-crema-100/70 p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap text-espresso-800" x-text="texto || 'Aún no se ha ejecutado ninguna actualización.'"></pre>
                </div>
                <div class="rounded-xl border border-crema-200 p-4 text-sm text-espresso-700">
                    <p class="font-semibold text-espresso-900">Qué hace "Actualizar ahora"</p>
                    <ol class="mt-2 list-inside list-decimal space-y-0.5">
                        <li>Respaldo completo (base de datos + fotos).</li>
                        <li>Descarga los cambios de GitHub (<span class="font-mono text-xs">git pull</span>).</li>
                        <li>Instala dependencias, actualiza la base de datos y compila la interfaz.</li>
                    </ol>
                    <p class="mt-2">También puede hacer doble clic en <span class="font-mono text-xs">actualizar.bat</span> en la carpeta del sistema.</p>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
