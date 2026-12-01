<x-vitrina.seccion :bloque="$b">
    <div class="revelar mx-auto max-w-3xl px-5 text-center sm:px-8">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-current/10 ring-1 ring-current/15">
            <x-icono nombre="whatsapp" clase="size-7" />
        </span>
        <h2 class="font-titulos mt-6 text-3xl font-semibold tracking-tight text-balance sm:text-5xl">{{ $b->texto('titulo') }}</h2>
        @if ($b->texto('texto') !== '')
            <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed whitespace-pre-line opacity-80 sm:text-lg">{{ $b->texto('texto') }}</p>
        @endif
        <a href="{{ $datos['whatsapp'] }}" target="_blank" rel="noopener noreferrer"
            class="mt-8 inline-flex items-center gap-2.5 rounded-full bg-[#1f8f4e] px-7 py-3.5 text-base font-semibold text-white shadow-elevada transition hover:-translate-y-0.5 hover:bg-[#1a7a43]">
            <x-icono nombre="whatsapp" clase="size-5" />
            {{ $b->texto('boton_texto') ?: 'Escribir por WhatsApp' }}
        </a>
    </div>
</x-vitrina.seccion>
