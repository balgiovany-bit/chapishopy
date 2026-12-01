@php
    $vistaPrevia ??= false;
    $conSecciones = isset($secciones);
@endphp
<x-layouts.vitrina :titulo="$pagina->meta_titulo ?: $pagina->titulo" :descripcion="$pagina->meta_descripcion"
    :canonica="route('vitrina.pagina', ['pagina' => $pagina->slug])" :vista-previa="$vistaPrevia">
    @if ($conSecciones)
        @php
            $estilo = $tema->plantilla->value;
            $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
            $primeraEsPortada = isset($secciones[0]) && in_array($secciones[0]['bloque']->tipo, ['portada', 'carrusel'], true);
        @endphp
        {{-- Si la página no empieza con una portada, el título va arriba, como en las de texto. --}}
        @if ($primeraEsPortada)
            <h1 class="sr-only">{{ $pagina->titulo }}</h1>
        @else
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <h1 class="{{ $estilo === 'minimalista' ? 'text-center font-titulos text-4xl' : 'text-3xl font-bold tracking-tight sm:text-4xl' }} text-stone-900">{{ $pagina->titulo }}</h1>
            </div>
        @endif

        {{-- La vista de cada sección sale del tipo (lista blanca), nunca de un texto guardado. --}}
        @foreach ($secciones as $indice => $seccion)
            @include('vitrina.secciones.'.$seccion['bloque']->tipo, [
                'b' => $seccion['bloque'],
                'datos' => $seccion['datos'],
                'primero' => false,
            ])
        @endforeach

        @if ($secciones === [])
            <section class="mx-auto my-14 max-w-7xl px-5 sm:px-8">
                <x-estado-vacio icono="documento" :titulo="$pagina->titulo" descripcion="Esta página se está preparando. Vuelva pronto." />
            </section>
        @endif
    @else
        <article class="mx-auto max-w-3xl px-5 sm:px-8">
            <h1 class="{{ $tema->plantilla->value === 'minimalista' ? 'text-center font-titulos text-4xl' : 'text-3xl font-bold tracking-tight sm:text-4xl' }} text-stone-900">{{ $pagina->titulo }}</h1>
            <div class="contenido-pagina mt-8">
                {{--
                    Única salida sin escapar de la vitrina, autorizada por CLAUDE.md §6:
                    es la salida de RenderizadorMarkdown, que escapa todo HTML escrito
                    por el comercio y bloquea los enlaces inseguros.
                --}}
                {!! $html !!}
            </div>
        </article>
    @endif
</x-layouts.vitrina>
