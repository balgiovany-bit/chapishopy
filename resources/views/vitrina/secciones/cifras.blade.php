@php
    $cifras = $b->lista('elementos');
    $estiloCifras = in_array($b->a('estilo'), ['grandes', 'tarjetas', 'divididas'], true) ? $b->a('estilo') : 'grandes';
    $columnas = match (count($cifras)) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-1 sm:grid-cols-3',
        default => 'grid-cols-2 lg:grid-cols-4',
    };
@endphp
<x-vitrina.seccion :bloque="$b" data-cifras-estilo="{{ $estiloCifras }}">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :antetitulo="$b->texto('antetitulo')" :titulo="$b->texto('titulo')" centro class="mb-12" />

        <dl @class([
            'grid text-center',
            $columnas,
            'gap-x-6 gap-y-10' => $estiloCifras === 'grandes',
            'gap-4 sm:gap-6' => $estiloCifras === 'tarjetas',
            'divide-current/15 gap-y-10 sm:divide-x' => $estiloCifras === 'divididas',
        ])>
            @foreach ($cifras as $cifra)
                <div @class([
                    'revelar flex flex-col-reverse items-center gap-2',
                    'rounded-caja bg-white px-4 py-8 text-stone-900 ring-1 ring-stone-900/5 shadow-suave' => $estiloCifras === 'tarjetas',
                    'px-4' => $estiloCifras === 'divididas',
                ])>
                    <dt class="text-sm font-medium opacity-75 sm:text-base">{{ $cifra['texto'] }}</dt>
                    <dd @class([
                        'font-titulos font-bold tracking-tight tabular-nums',
                        'text-5xl sm:text-6xl' => $estiloCifras !== 'tarjetas',
                        'text-4xl text-tienda-tinta sm:text-5xl' => $estiloCifras === 'tarjetas',
                    ])>{{ $cifra['numero'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</x-vitrina.seccion>
