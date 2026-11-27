{{-- Ventajas: icono de la lista blanca y texto escapado. --}}
@if ($p->ventajas !== [])
    <section class="mx-auto mt-10 max-w-7xl px-5 sm:px-8" aria-label="Por qué comprar en {{ $tiendaPublica->nombre }}">
        <ul class="grid gap-3 sm:grid-cols-2 {{ match (count($p->ventajas)) { 1 => '', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', default => 'lg:grid-cols-4' } }}">
            @foreach ($p->ventajas as $ventaja)
                <li class="flex items-center gap-3.5 rounded-caja bg-white/80 px-4 py-4 ring-1 ring-stone-200/70">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-tienda/10 text-tienda-tinta">
                        <x-icono :nombre="$ventaja['icono']" clase="size-5" />
                    </span>
                    <span class="text-sm leading-snug font-medium text-stone-700">{{ $ventaja['texto'] }}</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
