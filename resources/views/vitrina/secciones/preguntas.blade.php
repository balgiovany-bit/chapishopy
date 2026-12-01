<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" :subtitulo="$b->texto('subtitulo')" centro />
        <div class="revelar mt-10 divide-y divide-current/10 border-y border-current/10">
            @foreach ($b->lista('elementos') as $p)
                <details class="group py-1" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-left text-base font-semibold sm:text-lg [&::-webkit-details-marker]:hidden">
                        {{ $p['pregunta'] }}
                        <span class="grid size-8 shrink-0 place-items-center rounded-full ring-1 ring-current/15 transition group-open:rotate-45">
                            <x-icono nombre="mas" clase="size-4" />
                        </span>
                    </summary>
                    <p class="pr-12 pb-6 text-base leading-relaxed whitespace-pre-line opacity-75">{{ $p['respuesta'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</x-vitrina.seccion>
