<x-dynamic-component :component="'layouts.'.$area" titulo="Notificaciones">
    <x-encabezado-pagina titulo="Notificaciones" descripcion="Lo que pasó mientras no estaba: pedidos, comprobantes, inventario y soporte.">
        @if (! isset($impersonacion) && $avisos->contains(fn ($aviso) => $aviso->read_at === null))
            <x-slot:acciones>
                <form method="POST" action="{{ route($area.'.notificaciones.leer-todas') }}" data-envio-unico>
                    @csrf
                    <x-boton variante="secundario" icono="check-circulo">Marcar todas como leídas</x-boton>
                </form>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

    @isset($impersonacion)
        <p class="mt-6 flex items-start gap-2 rounded-caja bg-acento-50 px-4 py-3 text-sm text-acento-900 ring-1 ring-acento-600/20">
            <x-icono nombre="soporte" clase="mt-0.5 size-4 shrink-0" />
            <span>{{ App\Http\Controllers\Autenticacion\NotificacionesBaseController::NOTA_SOPORTE }} Puede abrirlos para revisar a qué llevan.</span>
        </p>
    @endisset

    <section class="tarjeta mt-8 overflow-hidden">
        <ul class="divide-y divide-stone-100">
            @forelse ($avisos as $aviso)
                @php($tipo = App\Enums\TipoNotificacion::tryFrom($aviso->data['tipo'] ?? ''))
                <li>
                    <form method="POST" action="{{ route($area.'.notificaciones.abrir', $aviso->id) }}">
                        @csrf
                        <button type="submit" class="flex w-full items-start gap-4 px-5 py-4 text-left transition hover:bg-stone-50 {{ $aviso->read_at ? '' : 'bg-marca-50/40' }}">
                            <span @class([
                                'grid size-10 shrink-0 place-items-center rounded-full',
                                'bg-red-50 text-red-600' => $tipo?->tono() === 'peligro',
                                'bg-acento-50 text-acento-700' => $tipo?->tono() === 'aviso',
                                'bg-sky-50 text-sky-700' => ! in_array($tipo?->tono(), ['peligro', 'aviso'], true),
                            ])>
                                <x-icono :nombre="$tipo?->icono() ?? 'info'" clase="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm {{ $aviso->read_at ? 'font-medium text-stone-700' : 'font-semibold text-stone-900' }}">{{ $aviso->data['titulo'] ?? 'Aviso' }}</span>
                                    <span class="shrink-0 text-xs text-stone-500" title="{{ $aviso->created_at->timezone(config('app.zona_horaria_visual'))->format('d/m/Y H:i') }}">{{ $aviso->created_at->diffForHumans() }}</span>
                                </span>
                                <span class="mt-0.5 block text-sm text-stone-600">{{ $aviso->data['texto'] ?? '' }}</span>
                            </span>
                            @unless ($aviso->read_at)
                                <span class="mt-1.5 size-2.5 shrink-0 rounded-full bg-marca-600" aria-label="Sin leer"></span>
                            @endunless
                        </button>
                    </form>
                </li>
            @empty
                <li><x-estado-vacio icono="campana" titulo="Sin notificaciones" descripcion="Aquí le avisaremos de pedidos nuevos, comprobantes por validar, stock bajo y respuestas de soporte." /></li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $avisos->links() }}</div>
</x-dynamic-component>
