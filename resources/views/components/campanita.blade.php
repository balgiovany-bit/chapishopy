@props(['href', 'recientes' => null, 'leerTodas' => null, 'pendientes' => 0, 'oscuro' => false, 'abre' => 'abajo', 'soporte' => false])
@php
    $etiqueta = match (true) {
        $pendientes === 0 => 'Notificaciones',
        $pendientes === 1 => '1 notificación sin leer',
        default => "{$pendientes} notificaciones sin leer",
    };
    // Junto al menú lateral se abre hacia arriba; en el encabezado del teléfono, hacia abajo.
    $posicion = $abre === 'arriba' ? 'bottom-full left-0 mb-3' : 'top-full right-0 mt-2';
@endphp
{{--
    La campanita: sin JavaScript es un enlace a la lista de avisos. Con JavaScript
    abre un desplegable con los últimos, se actualiza sola y avisa lo nuevo
    (resources/js/comun/campanita.js). El número rojo pulsa mientras haya sin leer.
--}}
<div {{ $attributes->merge(['class' => 'relative']) }} data-campanita-contenedor @if ($recientes) data-campanita-recientes="{{ $recientes }}" @endif>
    <a href="{{ $href }}" data-campanita title="{{ $etiqueta }}" aria-label="{{ $etiqueta }}" aria-haspopup="true" aria-expanded="false"
        @class([
            'relative inline-grid place-items-center rounded-lg p-2 transition',
            'text-stone-400 hover:bg-white/5 hover:text-white' => $oscuro && $pendientes === 0,
            'text-acento-300 hover:bg-white/5' => $oscuro && $pendientes > 0,
            'text-stone-500 hover:bg-stone-100 hover:text-stone-800' => ! $oscuro && $pendientes === 0,
            'text-marca-700 hover:bg-marca-50' => ! $oscuro && $pendientes > 0,
        ])>
        <x-icono nombre="campana" clase="size-6 {{ $pendientes > 0 ? 'campana-sacudir' : '' }}" />
        <span data-campanita-numero @class([
            'absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[11px] leading-none font-bold text-white tabular-nums ring-2',
            $oscuro ? 'ring-stone-950' : 'ring-white',
        ]) @if ($pendientes === 0) hidden @endif aria-hidden="true">{{ $pendientes > 99 ? '99+' : $pendientes }}</span>
        <span data-campanita-pulso class="absolute -top-1 -right-1 size-5 animate-ping rounded-full bg-red-500/60" @if ($pendientes === 0) hidden @endif aria-hidden="true"></span>
    </a>

    <div data-campanita-panel hidden role="dialog" aria-label="Notificaciones"
        class="absolute {{ $posicion }} z-50 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl bg-white text-left text-stone-900 shadow-elevada ring-1 ring-stone-900/10">
        <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-3">
            <p class="text-sm font-semibold">Notificaciones</p>
            @if ($leerTodas && ! $soporte)
                <form method="POST" action="{{ $leerTodas }}" data-campanita-leer-todas @if ($pendientes === 0) hidden @endif>
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-marca-700 hover:text-marca-900">Marcar todas como leídas</button>
                </form>
            @endif
        </div>
        @if ($soporte)
            <p class="flex items-start gap-2 border-b border-acento-100 bg-acento-50 px-4 py-2.5 text-xs text-acento-900">
                <x-icono nombre="soporte" clase="mt-px size-4 shrink-0" />
                <span>{{ App\Http\Controllers\Autenticacion\NotificacionesBaseController::NOTA_SOPORTE }}</span>
            </p>
        @endif
        {{-- La llena campanita.js con textContent; cada aviso se abre con un POST que lo marca leído. --}}
        <ul data-campanita-lista class="max-h-96 divide-y divide-stone-100 overflow-y-auto">
            <li class="px-4 py-6 text-center text-sm text-stone-500">Cargando…</li>
        </ul>
        <a href="{{ $href }}" class="block border-t border-stone-100 bg-stone-50 px-4 py-2.5 text-center text-sm font-semibold text-marca-700 hover:bg-stone-100">Ver todas las notificaciones</a>
    </div>
</div>
