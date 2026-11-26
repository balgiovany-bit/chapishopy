<x-layouts.plataforma titulo="Resumen">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Resumen" descripcion="Estado general de las tiendas y la actividad reciente.">
        <x-slot:acciones>
            <x-boton :href="route('plataforma.tiendas.create')" icono="mas">Nueva tienda</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Tiendas activas" :valor="number_format($tiendasActivas)" icono="tienda" />
        <x-estadistica etiqueta="Suspendidas" :valor="number_format($tiendasSuspendidas)" icono="pausa" tono="peligro" />
        <x-estadistica etiqueta="Nuevas en 30 días" :valor="number_format($tiendasNuevasMes)" icono="destellos" tono="acento" />
        <x-estadistica etiqueta="Sesiones de soporte abiertas" :valor="number_format($impersonacionesVigentes)" icono="soporte" tono="neutro" detalle="Caducan a los 30 minutos" />
    </div>

    {{-- Agregados de todas las tiendas: solo números, nunca filas de un comercio. --}}
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <x-estadistica etiqueta="Pedidos pagados en 30 días" :valor="number_format($metricas['pedidos'])" icono="bolsa" tono="neutro" />
        <x-estadistica etiqueta="Vendido en 30 días" :valor="App\Servicios\Dinero::formatear($metricas['vendido'])" icono="grafica" tono="acento" detalle="Suma de todas las tiendas" />
        <x-estadistica etiqueta="Facturas emitidas" :valor="number_format($metricas['facturas'])" icono="documento" tono="neutro" detalle="Últimos 30 días, sin notas de crédito" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="tarjeta overflow-hidden">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <h2 class="text-base font-semibold text-stone-900">Tiendas recientes</h2>
                <a href="{{ route('plataforma.tiendas.index') }}" class="text-sm font-semibold text-marca-700 hover:text-marca-800">Ver todas</a>
            </div>
            <ul class="divide-y divide-stone-100">
                @forelse ($ultimasTiendas as $tienda)
                    <li>
                        <a href="{{ route('plataforma.tiendas.show', $tienda) }}" class="flex items-center gap-4 px-6 py-3.5 transition hover:bg-stone-50">
                            <span class="grid size-9 place-items-center rounded-lg bg-stone-100 text-stone-500"><x-icono nombre="tienda" clase="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-stone-900">{{ $tienda->nombre }}</span>
                                <span class="block truncate text-xs text-stone-500">{{ $tienda->slug }} · {{ $tienda->suscripcionVigente?->plan?->nombre ?? 'Sin plan' }}</span>
                            </span>
                            <x-insignia :tono="$tienda->estado->tono()">{{ $tienda->estado->etiqueta() }}</x-insignia>
                        </a>
                    </li>
                @empty
                    <li><x-estado-vacio icono="tienda" titulo="Todavía no hay tiendas" /></li>
                @endforelse
            </ul>
        </section>

        <section class="tarjeta overflow-hidden">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <h2 class="text-base font-semibold text-stone-900">Actividad reciente</h2>
                <a href="{{ route('plataforma.auditoria.index') }}" class="text-sm font-semibold text-marca-700 hover:text-marca-800">Ver auditoría</a>
            </div>
            <ul class="divide-y divide-stone-100">
                @forelse ($ultimosEventos as $registro)
                    <li class="flex items-center gap-4 px-6 py-3.5">
                        <x-insignia :tono="$registro->evento->tono()">{{ $registro->evento->etiqueta() }}</x-insignia>
                        <span class="min-w-0 flex-1 truncate text-sm text-stone-600">{{ $registro->tienda?->nombre ?? 'Plataforma' }}</span>
                        <span class="text-xs whitespace-nowrap text-stone-400"><x-fecha :valor="$registro->created_at" relativa /></span>
                    </li>
                @empty
                    <li><x-estado-vacio icono="bitacora" titulo="Sin actividad registrada" /></li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.plataforma>
