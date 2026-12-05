@php
    $estilo = $tema->plantilla->value;
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $primeraEsPortada = isset($secciones[0]) && in_array($secciones[0]['bloque']->tipo, ['portada', 'carrusel'], true);
    // Encabezado transparente: solo si la primera sección es una portada con foto de borde a borde.
    $encabezadoTransparente = isset($secciones[0]) && $tema->personalizacion->encabezadoSobre($secciones[0]['bloque']);
@endphp
<x-layouts.vitrina :canonica="route('vitrina.portada')" :vista-previa="$vistaPrevia ?? false" :encabezado-transparente="$encabezadoTransparente">
    @unless ($primeraEsPortada)
        <h1 class="sr-only">{{ $tiendaPublica->nombre }}</h1>
    @endunless

    {{-- Secciones en el orden que eligió el comercio con el editor. La vista sale del tipo (lista blanca), nunca de un texto guardado. --}}
    @foreach ($secciones as $indice => $seccion)
        @include('vitrina.secciones.'.$seccion['bloque']->tipo, [
            'b' => $seccion['bloque'],
            'datos' => $seccion['datos'],
            'primero' => $indice === 0,
            'bajoEncabezado' => $indice === 0 && $encabezadoTransparente,
        ])

        @if ($indice === 0 && ! $hayProductos)
            <section class="mx-auto my-14 max-w-7xl px-5 sm:px-8">
                <x-estado-vacio icono="bolsa" titulo="Pronto habrá productos aquí" descripcion="{{ $tiendaPublica->nombre }} está preparando su catálogo. Vuelva en unos días." />
            </section>
        @endif
    @endforeach

    @if ($secciones === [])
        <section class="mx-auto my-14 max-w-7xl px-5 sm:px-8">
            <x-estado-vacio icono="tienda" :titulo="$tiendaPublica->nombre" descripcion="Esta tienda está preparando su vitrina. Vuelva pronto." />
        </section>
    @endif
</x-layouts.vitrina>
