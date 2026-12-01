@php
    $elementos = $b->lista('elementos');
    $estiloVentajas = $b->a('estilo');
    $columnas = match (count($elementos)) {
        1 => 'sm:grid-cols-1',
        2 => 'sm:grid-cols-2',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp
<x-vitrina.seccion :bloque="$b" @class(['py-6! sm:py-8!' => $estiloVentajas === 'franja'])>
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" centro class="mb-10" />

        @if ($estiloVentajas === 'franja')
            <ul class="flex flex-wrap items-center justify-center gap-x-10 gap-y-4">
                @foreach ($elementos as $v)
                    <li class="flex items-center gap-2.5 text-sm font-semibold">
                        <x-icono :nombre="$v['icono']" clase="size-5 shrink-0 opacity-80" />
                        {{ $v['titulo'] }}
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="grid gap-4 sm:gap-6 {{ $columnas }}">
                @foreach ($elementos as $v)
                    <li @class([
                        'revelar flex gap-4',
                        'rounded-caja bg-white/70 p-6 text-stone-900 ring-1 ring-stone-900/5 shadow-suave' => $estiloVentajas === 'tarjetas',
                        'flex-col items-center text-center' => $estiloVentajas === 'sencillo',
                    ])>
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-tienda/10 text-tienda-tinta">
                            <x-icono :nombre="$v['icono']" clase="size-6" />
                        </span>
                        <div>
                            <p class="font-semibold">{{ $v['titulo'] }}</p>
                            @if ($v['texto'] !== '')
                                <p class="mt-1 text-sm leading-relaxed opacity-70">{{ $v['texto'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-vitrina.seccion>
