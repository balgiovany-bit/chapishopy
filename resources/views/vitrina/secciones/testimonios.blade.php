<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" centro />
        <ul class="mt-10 grid gap-5 sm:gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($b->lista('elementos') as $t)
                <li class="revelar flex flex-col rounded-caja bg-white p-7 text-stone-900 shadow-suave ring-1 ring-stone-900/5">
                    <div class="flex gap-0.5 text-tienda-secundario" role="img" aria-label="{{ $t['estrellas'] }} de 5 estrellas">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg viewBox="0 0 20 20" @class(['size-5', 'fill-current' => $i <= $t['estrellas'], 'fill-stone-200' => $i > $t['estrellas']]) aria-hidden="true"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" /></svg>
                        @endfor
                    </div>
                    <blockquote class="mt-5 flex-1 text-base leading-relaxed text-pretty whitespace-pre-line text-stone-700">«{{ $t['texto'] }}»</blockquote>
                    <div class="mt-6 flex items-center gap-3 border-t border-stone-100 pt-5">
                        <span class="grid size-10 place-items-center rounded-full bg-tienda text-sm font-semibold text-tienda-texto">{{ mb_strtoupper(mb_substr($t['nombre'] ?: '?', 0, 1)) }}</span>
                        <div>
                            <p class="text-sm font-semibold">{{ $t['nombre'] }}</p>
                            @if ($t['detalle'] !== '')
                                <p class="text-xs text-stone-500">{{ $t['detalle'] }}</p>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-vitrina.seccion>
