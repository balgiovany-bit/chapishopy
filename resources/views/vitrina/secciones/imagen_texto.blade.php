@php
    $imagen = $b->a('imagen') ? $almacen->url($b->a('imagen'), 1600) : null;
    $proporcion = match ($b->a('proporcion')) {
        'cuadrada' => 'aspect-square',
        'horizontal' => 'aspect-4/3',
        default => 'aspect-4/5',
    };
    $derecha = $b->a('posicion') === 'derecha';
@endphp
<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 sm:px-8 lg:grid-cols-2 lg:gap-20">
        <div @class(['revelar relative overflow-hidden rounded-caja', $proporcion, 'lg:order-last' => $derecha])>
            @if ($imagen)
                <img src="{{ $imagen }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
            @else
                <div class="tejido absolute inset-0 bg-tienda" aria-hidden="true"></div>
                <div class="destello absolute -right-10 -bottom-10 size-72 rounded-full bg-tienda-secundario/50 blur-3xl" aria-hidden="true"></div>
                <x-icono nombre="foto" clase="absolute inset-0 m-auto size-16 text-white/40" />
            @endif
        </div>
        <div class="revelar">
            <x-vitrina.encabezado-seccion :antetitulo="$b->texto('antetitulo')" :titulo="$b->texto('titulo')" class="max-w-xl" />
            @if ($b->texto('texto') !== '')
                <p class="mt-6 max-w-xl text-base leading-relaxed text-pretty whitespace-pre-line opacity-80 sm:text-lg">{{ $b->texto('texto') }}</p>
            @endif
            <div class="mt-8">
                <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" />
            </div>
        </div>
    </div>
</x-vitrina.seccion>
