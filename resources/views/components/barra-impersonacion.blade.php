@props(['soporte'])
{{-- Barra visible de impersonación: obligatoria mientras dure, en el panel y en el editor. --}}
<div data-barra-soporte class="sticky top-0 z-50 bg-acento-400 text-stone-950">
    <div class="mx-auto flex max-w-screen-2xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-2.5 text-sm sm:px-6">
        <p class="flex items-center gap-2 font-medium">
            <x-icono nombre="soporte" clase="size-5 shrink-0" />
            <span><strong class="font-bold">Sesión de soporte</strong> · {{ $soporte->administrador->nombre }} está operando <strong class="font-bold">{{ $soporte->tienda->nombre }}</strong></span>
        </p>
        <div class="flex items-center gap-4">
            <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums">
                <x-icono nombre="reloj" clase="size-4" />
                Caduca en <span data-impersonacion-expira="{{ $soporte->expira_at->toIso8601String() }}">{{ max(0, (int) now()->diffInMinutes($soporte->expira_at)) }} min</span>
            </span>
            <form method="POST" action="{{ route('panel.impersonacion.finalizar') }}">
                @csrf
                <button type="submit" class="rounded-md bg-stone-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-stone-800">Finalizar soporte</button>
            </form>
        </div>
    </div>
</div>
