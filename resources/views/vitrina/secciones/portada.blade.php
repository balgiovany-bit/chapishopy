@php
    $imagen = $b->a('imagen') ? $almacen->url($b->a('imagen'), 1600) : null;
    // El estilo sale de la lista blanca de EsquemaBloques; cualquier otro valor es la portada de siempre.
    $estilo = in_array($b->a('estilo'), ['dividida', 'tarjeta', 'degradado', 'enmarcada', 'revista'], true) ? $b->a('estilo') : 'fondo';
    $caja = $b->a('ancho') === 'caja';
    $centro = $b->a('alineacion') === 'centro';
    // Clases completas escritas aquí para que Tailwind las genere; la elección sale de listas blancas.
    $altura = match ($b->a('altura')) {
        'baja' => 'min-h-[14rem] sm:min-h-[17rem]',
        'alta' => 'min-h-[24rem] sm:min-h-[30rem]',
        // Con tope: en un monitor grande, «pantalla completa» era un muro de color.
        'completa' => 'min-h-[min(calc(100svh-4rem),40rem)]',
        default => 'min-h-[18rem] sm:min-h-[23rem]',
    };
    $vertical = in_array($b->a('vertical'), ['abajo', 'arriba'], true) ? $b->a('vertical') : 'centro';
    $velo = [0 => 'bg-black/0', 10 => 'bg-black/10', 20 => 'bg-black/20', 30 => 'bg-black/30', 40 => 'bg-black/40', 50 => 'bg-black/50', 60 => 'bg-black/60', 70 => 'bg-black/70', 80 => 'bg-black/80'][$b->a('oscurecer')] ?? 'bg-black/40';
    // Con la foto detrás del texto, la sección es oscura; en los demás estilos manda el esquema elegido.
    $sobreFoto = $imagen && in_array($estilo, ['fondo', 'tarjeta', 'enmarcada'], true);
    $esquema = match (true) {
        $sobreFoto => 'oscuro',
        $estilo === 'degradado' => 'color',
        default => $b->a('esquema') ?: 'color',
    };
    $colores = match ($esquema) {
        'color' => 'bg-tienda text-tienda-texto',
        'acento' => 'bg-tienda-secundario text-tienda-secundario-texto',
        'oscuro' => 'bg-stone-950 text-white',
        'blanco' => 'bg-white text-stone-900',
        default => 'bg-tienda/8 text-stone-900',
    };
    $intenso = in_array($esquema, ['color', 'oscuro', 'acento'], true);
    $alineacionVertical = ['centro' => 'items-center', 'abajo' => 'items-end', 'arriba' => 'items-start'][$vertical];
    $textos = fn (string $titulo) => ['centro' => $centro, 'titulo' => $titulo];
    $tituloNormal = 'text-3xl leading-[1.1] sm:text-5xl';
@endphp
<x-vitrina.seccion :bloque="$b" :esquema="$esquema" :espacio="false" :pegada="$primero && ! $caja" @class(['bg-transparent!' => $caja]) data-portada-estilo="{{ $estilo }}"
    :data-bajo-encabezado="($bajoEncabezado ?? false) ? 'si' : null">
    <div @class(['mx-auto max-w-7xl px-5 pt-4 sm:px-8 sm:pt-6' => $caja])>

        @if ($estilo === 'dividida')
            {{-- Texto a un lado y la imagen al otro, cortada en diagonal en la computadora. --}}
            <div @class(['relative isolate grid overflow-hidden lg:grid-cols-2', $altura, $colores, 'rounded-caja' => $caja])>
                <div @class(['absolute inset-0 -z-10', 'tejido' => $intenso, 'tejido-suave' => ! $intenso]) aria-hidden="true"></div>
                <div class="order-2 flex px-6 py-12 sm:px-12 lg:order-1 lg:py-16 {{ $alineacionVertical }} {{ $centro ? 'justify-center text-center' : '' }}">
                    @include('vitrina.secciones.partes.portada-textos', $textos($tituloNormal))
                </div>
                <div class="relative order-1 min-h-64 lg:order-2 lg:min-h-full">
                    @if ($imagen)
                        <img src="{{ $imagen }}" alt="" class="portada-imagen absolute inset-0 size-full object-cover lg:[clip-path:polygon(14%_0,100%_0,100%_100%,0_100%)]" @if ($primero) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    @else
                        <div class="absolute inset-0 bg-linear-to-br from-tienda-secundario/70 to-tienda-secundario/20 lg:[clip-path:polygon(14%_0,100%_0,100%_100%,0_100%)]" aria-hidden="true"></div>
                        <div class="destello absolute top-10 right-10 size-56 rounded-full bg-white/25 blur-2xl" aria-hidden="true"></div>
                    @endif
                </div>
            </div>

        @elseif ($estilo === 'degradado')
            {{-- Degradado del color principal al de acento, formas suaves y la foto flotando inclinada. --}}
            <div @class(['relative isolate overflow-hidden bg-linear-to-br from-tienda from-35% to-tienda-secundario text-tienda-texto', $altura, 'rounded-caja' => $caja])>
                <div class="tejido absolute inset-0 -z-10 opacity-60" aria-hidden="true"></div>
                <div class="destello absolute -top-24 left-1/3 -z-10 size-96 rounded-full bg-white/20 blur-3xl" aria-hidden="true"></div>
                <div class="destello absolute -bottom-32 -left-16 -z-10 size-80 rounded-full bg-tienda-secundario/50 blur-3xl" aria-hidden="true"></div>
                <div class="mx-auto grid h-full max-w-7xl items-center gap-10 px-6 py-12 sm:px-12 lg:grid-cols-[1.1fr_1fr] lg:py-16">
                    <div class="flex {{ $centro ? 'justify-center text-center' : '' }}">
                        @include('vitrina.secciones.partes.portada-textos', $textos($tituloNormal))
                    </div>
                    @if ($imagen)
                        <div class="relative mx-auto w-full max-w-md lg:max-w-none">
                            <div class="absolute -inset-3 rotate-6 rounded-caja bg-white/15 ring-1 ring-white/30" aria-hidden="true"></div>
                            <img src="{{ $imagen }}" alt="" class="relative aspect-4/3 w-full -rotate-2 rounded-caja object-cover shadow-2xl ring-4 ring-white/70" @if ($primero) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                        </div>
                    @endif
                </div>
            </div>

        @elseif ($estilo === 'revista')
            {{-- Título enorme, como portada de revista, y la imagen en una franja ancha debajo. --}}
            <div @class(['relative isolate overflow-hidden', $colores, 'rounded-caja' => $caja])>
                <div @class(['absolute inset-0 -z-10', 'tejido' => $intenso, 'tejido-suave' => ! $intenso]) aria-hidden="true"></div>
                <div class="mx-auto max-w-7xl px-6 pt-12 pb-8 sm:px-12 sm:pt-16 {{ $centro ? 'text-center' : '' }}">
                    @include('vitrina.secciones.partes.portada-textos', $textos('text-5xl leading-[0.95] uppercase sm:text-7xl lg:text-8xl') + ['ancho' => true])
                </div>
                @if ($imagen)
                    <div class="mx-auto max-w-7xl px-4 pb-6 sm:px-8 sm:pb-10">
                        <img src="{{ $imagen }}" alt="" class="portada-imagen aspect-video w-full rounded-caja object-cover shadow-elevada sm:aspect-21/9" @if ($primero) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    </div>
                @endif
            </div>

        @else
            {{-- Imagen de fondo (la de siempre), tarjeta y enmarcada: el texto va encima de la foto. --}}
            <div data-caja-foto @class([
                'relative isolate flex overflow-hidden', $altura,
                'rounded-caja' => $caja,
                'bg-stone-900 text-white' => $imagen,
                $colores => ! $imagen,
            ])>
                @if ($imagen)
                    <img src="{{ $imagen }}" alt="" class="portada-imagen absolute inset-0 -z-20 size-full object-cover" @if ($primero) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    <div class="absolute inset-0 -z-10 {{ $estilo === 'tarjeta' ? 'bg-black/10' : $velo }}" aria-hidden="true"></div>
                    @if ($estilo !== 'tarjeta')
                        <div class="absolute inset-x-0 bottom-0 -z-10 h-2/3 bg-linear-to-t from-black/45 to-transparent" aria-hidden="true"></div>
                    @endif
                @else
                    <div @class(['absolute inset-0 -z-10', 'tejido' => $intenso, 'tejido-suave' => ! $intenso]) aria-hidden="true"></div>
                    <div class="destello absolute -top-32 -right-20 -z-10 size-112 rounded-full bg-tienda-secundario/35 blur-3xl" aria-hidden="true"></div>
                    <div class="destello absolute -bottom-40 -left-24 -z-10 size-96 rounded-full bg-white/20 blur-3xl" aria-hidden="true"></div>
                @endif
                @if ($estilo === 'enmarcada')
                    {{-- El marco: una línea clara por dentro del borde. --}}
                    <div class="pointer-events-none absolute inset-3 rounded-caja ring-1 ring-current/50 sm:inset-5" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute inset-5 rounded-caja ring-1 ring-current/20 sm:inset-8" aria-hidden="true"></div>
                @endif

                <div data-texto-vertical="{{ $vertical }}" @class([
                    'mx-auto flex w-full max-w-7xl px-6 py-10 sm:px-12 sm:py-14', $alineacionVertical,
                    'justify-center text-center' => $centro || $estilo === 'enmarcada',
                ])>
                    @if ($estilo === 'tarjeta')
                        {{-- La tarjeta es blanca: sus botones toman los colores de la tienda (data-esquema). --}}
                        <div data-esquema="blanco" @class(['max-w-xl rounded-caja bg-white/90 p-7 text-stone-900 shadow-2xl ring-1 ring-white/60 backdrop-blur-md sm:p-10', 'mx-auto' => $centro])>
                            @include('vitrina.secciones.partes.portada-textos', $textos($tituloNormal))
                        </div>
                    @elseif ($estilo === 'enmarcada')
                        @include('vitrina.secciones.partes.portada-textos', ['centro' => true, 'titulo' => 'text-4xl leading-[1.05] sm:text-6xl lg:text-7xl'])
                    @else
                        @include('vitrina.secciones.partes.portada-textos', $textos($tituloNormal))
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-vitrina.seccion>
