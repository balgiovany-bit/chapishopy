@php
    $estiloLlamada = in_array($b->a('estilo'), ['banda', 'tarjeta', 'imagen'], true) ? $b->a('estilo') : 'banda';
    $imagen = $estiloLlamada === 'imagen' && $b->a('imagen') ? $almacen->url($b->a('imagen'), 1200) : null;
@endphp
<x-vitrina.seccion :bloque="$b" :esquema="$estiloLlamada === 'tarjeta' ? 'claro' : null" data-llamada-estilo="{{ $estiloLlamada }}">
    @if ($estiloLlamada === 'tarjeta')
        {{-- Tarjeta: el degradado va en la tarjeta, no en toda la sección. --}}
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <div data-esquema="color" class="revelar relative overflow-hidden rounded-[2rem] bg-linear-to-br from-tienda from-40% to-tienda-secundario px-6 py-14 text-center text-tienda-texto shadow-elevada sm:px-16 sm:py-20">
                <div class="destello absolute -top-24 -right-16 size-72 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>
                <div class="relative mx-auto max-w-2xl">
                    @include('vitrina.secciones.partes.llamada-textos', ['b' => $b, 'centro' => true])
                    @include('vitrina.secciones.partes.llamada-botones', ['b' => $b, 'centro' => $estiloLlamada !== 'imagen'])
                </div>
            </div>
        </div>
    @elseif ($estiloLlamada === 'imagen')
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 sm:px-8 lg:grid-cols-[1.1fr_1fr] lg:gap-16">
            <div class="revelar">
                @include('vitrina.secciones.partes.llamada-textos', ['b' => $b, 'centro' => false])
                @include('vitrina.secciones.partes.llamada-botones', ['b' => $b, 'centro' => $estiloLlamada !== 'imagen'])
            </div>
            <div class="revelar relative aspect-4/3 overflow-hidden rounded-caja shadow-elevada lg:rotate-2">
                @if ($imagen)
                    <img src="{{ $imagen }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                @else
                    <div class="tejido absolute inset-0 bg-tienda" aria-hidden="true"></div>
                    <x-icono nombre="foto" clase="absolute inset-0 m-auto size-16 text-white/40" />
                @endif
            </div>
        </div>
    @else
        <div class="revelar mx-auto max-w-3xl px-5 text-center sm:px-8">
            @include('vitrina.secciones.partes.llamada-textos', ['b' => $b, 'centro' => true])
            @include('vitrina.secciones.partes.llamada-botones', ['b' => $b, 'centro' => $estiloLlamada !== 'imagen'])
        </div>
    @endif
</x-vitrina.seccion>
