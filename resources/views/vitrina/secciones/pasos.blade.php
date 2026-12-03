@php
    $pasos = $b->lista('elementos');
    $enTarjetas = $b->a('estilo') === 'tarjetas';
    $columnas = match (count($pasos)) {
        2 => 'md:grid-cols-2',
        4 => 'md:grid-cols-2 lg:grid-cols-4',
        5 => 'md:grid-cols-3 lg:grid-cols-5',
        default => 'md:grid-cols-3',
    };
@endphp
<x-vitrina.seccion :bloque="$b" data-pasos-estilo="{{ $enTarjetas ? 'tarjetas' : 'linea' }}">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :antetitulo="$b->texto('antetitulo')" :titulo="$b->texto('titulo')" :subtitulo="$b->texto('subtitulo')" centro class="mb-12" />

        <ol class="relative grid gap-8 {{ $columnas }}">
            @unless ($enTarjetas)
                {{-- La línea que une los pasos, detrás de los círculos (solo cuando van en fila). --}}
                <span class="absolute inset-x-[10%] top-7 hidden h-0.5 bg-current/15 md:block" aria-hidden="true"></span>
            @endunless
            @foreach ($pasos as $paso)
                <li @class([
                    'revelar relative flex flex-col items-center text-center',
                    'rounded-caja bg-white/80 px-6 pt-10 pb-8 text-stone-900 ring-1 ring-stone-900/5 shadow-suave' => $enTarjetas,
                ])>
                    @if ($enTarjetas)
                        <span class="font-titulos absolute top-3 left-5 text-5xl font-bold text-tienda/15" aria-hidden="true">{{ $loop->iteration }}</span>
                    @endif
                    <span class="relative grid size-14 place-items-center rounded-full bg-tienda text-tienda-texto shadow-elevada ring-4 ring-white/70">
                        <x-icono :nombre="$paso['icono']" clase="size-6" />
                        @unless ($enTarjetas)
                            <span class="absolute -top-1.5 -right-1.5 grid size-6 place-items-center rounded-full bg-tienda-secundario text-xs font-bold text-tienda-secundario-texto">{{ $loop->iteration }}</span>
                        @endunless
                    </span>
                    <p class="mt-5 text-lg font-semibold"><span class="sr-only">Paso {{ $loop->iteration }}: </span>{{ $paso['titulo'] }}</p>
                    @if ($paso['texto'] !== '')
                        <p class="mt-2 max-w-xs text-sm leading-relaxed opacity-75">{{ $paso['texto'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</x-vitrina.seccion>
