@php
    // El tamaño también se nota en el teléfono: las grandes van de una en una; las pequeñas, de dos en dos.
    $columnas = match ($b->a('columnas')) {
        '2' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-2',
        '3' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
        '5' => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5',
        '6' => 'grid-cols-2 sm:grid-cols-4 lg:grid-cols-6',
        default => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4',
    };
    $anchoTarjeta = match ($b->a('columnas')) {
        '2' => 'w-[85%] sm:w-[48%] lg:w-[calc((100%-1.5rem)/2)]',
        '3' => 'w-[80%] sm:w-[48%] lg:w-[calc((100%-3rem)/3)]',
        '5' => 'w-[60%] sm:w-[32%] lg:w-[calc((100%-6rem)/5)]',
        '6' => 'w-[45%] sm:w-[24%] lg:w-[calc((100%-7.5rem)/6)]',
        default => 'w-[72%] sm:w-[42%] lg:w-[calc((100%-4.5rem)/4)]',
    };
@endphp
<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" :subtitulo="$b->texto('subtitulo')" />
            @if ($datos['ver_todo'] && $b->texto('boton_texto') !== '')
                <a href="{{ $datos['ver_todo'] }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold underline-offset-4 hover:underline">
                    {{ $b->texto('boton_texto') }}
                    <x-icono nombre="flecha-derecha" clase="size-4 transition-transform group-hover:translate-x-0.5" />
                </a>
            @endif
        </div>

        @if ($b->a('disposicion') === 'carrusel')
            <div class="relative mt-8" data-deslizable>
                <div class="deslizable -mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-px-5 px-5 pb-2 sm:-mx-8 sm:scroll-px-8 sm:px-8 lg:gap-6" data-deslizable-pista>
                    @foreach ($datos['productos'] as $producto)
                        <div class="shrink-0 snap-start {{ $anchoTarjeta }}">
                            <x-vitrina.tarjeta-producto :producto="$producto" :estilo="$estilo" class="h-full" />
                        </div>
                    @endforeach
                </div>
                <div class="mt-6 hidden justify-end gap-2 sm:flex">
                    <button type="button" data-deslizable-anterior aria-label="Productos anteriores" class="grid size-10 place-items-center rounded-full ring-1 ring-current/20 transition hover:ring-current/60 disabled:opacity-30">
                        <x-icono nombre="chevron-izquierda" clase="size-5" />
                    </button>
                    <button type="button" data-deslizable-siguiente aria-label="Más productos" class="grid size-10 place-items-center rounded-full ring-1 ring-current/20 transition hover:ring-current/60 disabled:opacity-30">
                        <x-icono nombre="chevron-derecha" clase="size-5" />
                    </button>
                </div>
            </div>
        @else
            <div class="mt-8 grid gap-4 sm:gap-6 {{ $columnas }}">
                @foreach ($datos['productos'] as $producto)
                    <x-vitrina.tarjeta-producto :producto="$producto" :estilo="$estilo" class="revelar" />
                @endforeach
            </div>
        @endif
    </div>
</x-vitrina.seccion>
