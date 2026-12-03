@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@use('App\Servicios\Vitrina\TemaVitrina')
@php
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $p = $personalizacion;
    $logo = $apariencia->logo_public_id;
    $plantillaActual = old('plantilla', $apariencia->plantilla->value);
    $v = fn (string $campo, mixed $actual) => old("vitrina.{$campo}", $actual);
    $opcion = fn (string $campo) => (string) $v($campo, match ($campo) {
        'tipografia' => $p->tipografia,
        'esquinas' => $p->esquinas,
        'fondo' => $p->fondo,
        'portada_estilo' => $p->portadaEstilo,
        'foto_producto' => $p->fotoProducto,
        'columnas' => $p->columnas,
        'pie' => $p->pie,
        'logo_tamano' => $p->logoTamano,
    });
    $iconosPrevia = array_keys(P::ICONOS_VENTAJA);
    $navegacion = ['estilo' => 'Estilo', 'inicio' => 'Página de inicio', 'productos' => 'Productos', 'contacto' => 'Logo, pie y redes'];
@endphp
<x-layouts.panel titulo="Apariencia" modulo="contenido" :fuentes="['instrument-sans', 'lora', 'nunito']">
    <x-slot:cabeza>
        {{-- Colores iniciales de la vista previa: mismos valores validados que usa la vitrina. --}}
        <style nonce="{{ Vite::cspNonce() }}">[data-apariencia] { {{ $tema->declaracionesCss() }} }</style>
    </x-slot:cabeza>

    <x-encabezado-pagina antetitulo="Vitrina" titulo="Apariencia"
        descripcion="Haga que su tienda se vea como usted la imagina. Los cambios se ven al momento en la vista previa y se publican al guardar.">
        @if ($tiendaActiva->esPublica())
            <x-slot:acciones>
                <x-boton variante="secundario" icono="flecha-externa" :href="route('vitrina.portada', ['tienda' => $tiendaActiva->slug])" target="_blank" rel="noopener">Ver mi vitrina</x-boton>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

    <x-ayuda-pantalla :pasos="[
        'Elija la plantilla: la forma general de su tienda.',
        'Pulse una de las paletas de colores; la vista previa cambia al momento.',
        'Suba su logo en «Logo, pie y redes».',
        'Pulse «Guardar apariencia». Los compradores lo ven desde ese momento.',
        'Las secciones de la página de inicio (portada, productos, galerías) se arman en el Editor de la tienda.',
    ]" />

    <nav class="sticky top-0 z-20 -mx-1 mt-6 overflow-x-auto bg-stone-50/90 px-1 py-2 backdrop-blur" aria-label="Secciones de la apariencia">
        <ul class="flex gap-1 text-sm font-medium text-stone-600">
            @foreach ($navegacion as $ancla => $etiqueta)
                <li><a href="#{{ $ancla }}" class="block rounded-full px-3.5 py-1.5 whitespace-nowrap transition hover:bg-white hover:text-stone-900 hover:shadow-suave">{{ $etiqueta }}</a></li>
            @endforeach
        </ul>
    </nav>

    @if ($errors->any())
        <x-alerta tipo="error" class="mt-4">Revise los campos marcados: no se guardó ningún cambio.</x-alerta>
    @endif

    <form method="POST" action="{{ route('panel.apariencia.update') }}" enctype="multipart/form-data"
        class="mt-4 grid gap-6 xl:grid-cols-[1fr_24rem] xl:items-start" data-envio-unico data-apariencia>
        @csrf
        @method('PUT')

        <div class="min-w-0 space-y-10">
            {{-- ============ ESTILO ============ --}}
            <div id="estilo" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Estilo</h2>

                <fieldset class="tarjeta p-6">
                    <legend class="sr-only">Plantilla</legend>
                    <h3 class="text-base font-semibold text-stone-900">Plantilla</h3>
                    <p class="mt-1 text-sm text-stone-500">La distribución de la vitrina. Puede cambiarla cuando quiera; sus productos no se tocan.</p>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        @foreach ($plantillas as $plantilla)
                            <label class="group relative cursor-pointer">
                                <input type="radio" name="plantilla" value="{{ $plantilla->value }}" class="peer sr-only" @checked($plantillaActual === $plantilla->value) data-campo-previa="plantilla">
                                <span class="block overflow-hidden rounded-xl ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                    {{-- Miniatura dibujada con bloques: no hay imágenes que cargar. --}}
                                    <span class="block aspect-4/3 bg-stone-50 p-2.5" aria-hidden="true">
                                        @if ($plantilla->value === 'moderna')
                                            <span class="block h-3 rounded bg-tienda"></span>
                                            <span class="mt-1.5 block h-8 rounded-lg bg-tienda/70"></span>
                                            <span class="mt-1.5 grid grid-cols-3 gap-1"><span class="h-6 rounded-md bg-white shadow-suave"></span><span class="h-6 rounded-md bg-white shadow-suave"></span><span class="h-6 rounded-md bg-white shadow-suave"></span></span>
                                        @elseif ($plantilla->value === 'minimalista')
                                            <span class="mx-auto block h-2 w-10 rounded-sm bg-stone-800"></span>
                                            <span class="mx-auto mt-1 block h-1 w-16 rounded-sm bg-stone-300"></span>
                                            <span class="mt-2 grid grid-cols-3 gap-2"><span class="h-9 bg-stone-200"></span><span class="h-9 bg-stone-200"></span><span class="h-9 bg-stone-200"></span></span>
                                        @else
                                            <span class="flex items-center gap-1"><span class="h-2.5 w-6 rounded-sm bg-stone-700"></span><span class="h-2.5 flex-1 rounded-full bg-white ring-1 ring-stone-200"></span></span>
                                            <span class="mt-1.5 block h-7 rounded-md bg-tienda/15"></span>
                                            <span class="mt-1.5 grid grid-cols-4 gap-1"><span class="h-5 rounded bg-white ring-1 ring-stone-200"></span><span class="h-5 rounded bg-white ring-1 ring-stone-200"></span><span class="h-5 rounded bg-white ring-1 ring-stone-200"></span><span class="h-5 rounded bg-white ring-1 ring-stone-200"></span></span>
                                        @endif
                                    </span>
                                    <span class="block border-t border-stone-100 bg-white px-3 py-2.5">
                                        <span class="flex items-center justify-between text-sm font-semibold text-stone-900">
                                            {{ $plantilla->etiqueta() }}
                                            <x-icono nombre="check-circulo" clase="size-5 text-marca-600 opacity-0 transition group-has-checked:opacity-100" />
                                        </span>
                                        <span class="mt-0.5 block text-xs leading-snug text-stone-500">{{ $plantilla->descripcion() }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('plantilla')<p class="error-campo">{{ $message }}</p>@enderror
                </fieldset>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Colores</h3>
                    <p class="mt-1 text-sm text-stone-500">Elija una paleta pensada para leerse bien todo el día, o ponga sus propios colores. El color del texto encima se elige solo.</p>

                    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4" data-paletas hidden>
                        @foreach (TemaVitrina::PALETAS as [$nombre, $principal, $acento])
                            <button type="button" data-paleta data-primario="{{ $principal }}" data-secundario="{{ $acento }}"
                                class="flex items-center gap-2.5 rounded-xl bg-white px-3 py-2.5 text-left text-xs font-medium text-stone-700 ring-1 ring-stone-200 transition hover:ring-stone-400 aria-pressed:ring-2 aria-pressed:ring-marca-600">
                                <span class="flex shrink-0 -space-x-1.5" aria-hidden="true">
                                    <span class="size-5 rounded-full ring-2 ring-white" data-muestra-color="{{ $principal }}"></span>
                                    <span class="size-5 rounded-full ring-2 ring-white" data-muestra-color="{{ $acento }}"></span>
                                </span>
                                {{ $nombre }}
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach (['color_primario' => ['Color principal', 'Botones, enlaces y precios.'], 'color_secundario' => ['Color de acento', 'Ofertas, contador del carrito y detalles.']] as $campo => [$etiqueta, $ayuda])
                            <div>
                                <label for="campo-{{ $campo }}" class="etiqueta">{{ $etiqueta }}</label>
                                <div class="mt-1.5 flex items-center gap-3">
                                    <input type="color" value="{{ old($campo, $apariencia->{$campo}) }}" data-selector-color="campo-{{ $campo }}"
                                        class="h-11 w-14 shrink-0 cursor-pointer rounded-lg border-0 bg-white p-1 ring-1 ring-stone-300" aria-label="Elegir {{ mb_strtolower($etiqueta) }}" hidden>
                                    <input id="campo-{{ $campo }}" type="text" name="{{ $campo }}" value="{{ old($campo, $apariencia->{$campo}) }}" required maxlength="7"
                                        pattern="#[0-9A-Fa-f]{6}" placeholder="#17644E" spellcheck="false" autocomplete="off" data-color-hex="{{ $campo }}"
                                        class="entrada mt-0 font-mono uppercase {{ $errors->has($campo) ? 'entrada-error' : '' }}" aria-describedby="ayuda-{{ $campo }}">
                                </div>
                                @error($campo)
                                    <p class="error-campo">{{ $message }}</p>
                                @else
                                    <p id="ayuda-{{ $campo }}" class="ayuda">{{ $ayuda }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 hidden items-center gap-1.5 text-xs font-medium text-acento-700" data-aviso-contraste>
                        <x-icono nombre="alerta" clase="size-4" /> Este color principal es muy claro: los precios se mostrarán en gris oscuro para que se lean.
                    </p>
                </section>

                <fieldset class="tarjeta p-6">
                    <legend class="sr-only">Tipografía</legend>
                    <h3 class="text-base font-semibold text-stone-900">Tipografía</h3>
                    <p class="mt-1 text-sm text-stone-500">Todas se leen bien en el teléfono. Se cargan desde su propia tienda, sin servicios externos.</p>
                    @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::TipografiasExtra])
                    <div class="mt-5 grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach (P::OPCIONES['tipografia'] as $valor => $etiqueta)
                            <label class="group cursor-pointer">
                                <input type="radio" name="vitrina[tipografia]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('tipografia') === $valor) data-campo-previa="tipografia">
                                <span class="flex h-full flex-col rounded-xl bg-white p-3.5 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                    @if ($valor === 'plantilla')
                                        <span class="grid h-10 place-items-center text-stone-400" aria-hidden="true"><x-icono nombre="capas" clase="size-6" /></span>
                                    @else
                                        <span data-tipografia="{{ $valor }}" class="font-titulos h-10 text-3xl leading-10 text-stone-900" aria-hidden="true">Aa</span>
                                    @endif
                                    <span class="mt-2 text-sm font-semibold text-stone-900">{{ $etiqueta }}</span>
                                    <span class="mt-0.5 text-xs leading-snug text-stone-500">{{ P::DESCRIPCION_TIPOGRAFIA[$valor] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('vitrina.tipografia')<p class="error-campo">{{ $message }}</p>@enderror
                </fieldset>

                <div class="grid gap-6 lg:grid-cols-2">
                    <fieldset class="tarjeta p-6">
                        <legend class="sr-only">Esquinas</legend>
                        <h3 class="text-base font-semibold text-stone-900">Esquinas</h3>
                        <p class="mt-1 text-sm text-stone-500">De botones, tarjetas y fotos.</p>
                        <div class="mt-5 grid grid-cols-2 gap-3">
                            @foreach (P::OPCIONES['esquinas'] as $valor => $etiqueta)
                                <label class="group cursor-pointer">
                                    <input type="radio" name="vitrina[esquinas]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('esquinas') === $valor) data-campo-previa="esquinas">
                                    <span class="flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                        <span @if ($valor !== 'plantilla') data-esquinas="{{ $valor }}" @endif
                                            class="size-9 shrink-0 {{ $valor === 'plantilla' ? 'rounded-lg border-2 border-dashed border-stone-300' : 'rounded-caja bg-tienda/15 ring-2 ring-tienda/40' }}" aria-hidden="true"></span>
                                        <span class="text-sm font-medium text-stone-800">{{ $etiqueta }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="tarjeta p-6">
                        <legend class="sr-only">Fondo</legend>
                        <h3 class="text-base font-semibold text-stone-900">Fondo</h3>
                        <p class="mt-1 text-sm text-stone-500">Tonos claros y cálidos, que no cansan.</p>
                        <div class="mt-5 grid grid-cols-2 gap-3">
                            @foreach (P::OPCIONES['fondo'] as $valor => $etiqueta)
                                <label class="group cursor-pointer">
                                    <input type="radio" name="vitrina[fondo]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('fondo') === $valor) data-campo-previa="fondo">
                                    <span class="flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                        <span data-fondo="{{ $valor }}" class="size-9 shrink-0 rounded-lg bg-fondo-tienda ring-1 ring-stone-300" aria-hidden="true"></span>
                                        <span class="text-sm font-medium text-stone-800">{{ $etiqueta }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </div>

            {{-- ============ PÁGINA DE INICIO ============ --}}
            <div id="inicio" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Página de inicio</h2>

                {{-- La portada y las secciones ahora se arman en el editor de la tienda. --}}
                <section class="relative isolate overflow-hidden rounded-2xl bg-stone-950 p-6 text-white shadow-elevada sm:p-8">
                    <div class="absolute -top-20 -right-16 -z-10 size-72 rounded-full bg-marca-500/40 blur-3xl" aria-hidden="true"></div>
                    <div class="absolute -bottom-24 left-10 -z-10 size-64 rounded-full bg-acento-400/25 blur-3xl" aria-hidden="true"></div>
                    <p class="text-xs font-semibold tracking-[0.2em] text-marca-300 uppercase">Editor de la tienda</p>
                    <h3 class="mt-2 text-2xl font-semibold tracking-tight">Arme su página de inicio como quiera</h3>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-stone-300">Portadas con imagen, carruseles, productos destacados, reseñas, preguntas frecuentes, promociones con cuenta regresiva y más. Agregue, ordene y vea los cambios al momento antes de publicar.</p>
                    <a href="{{ route('panel.editor.edit') }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-stone-900 transition hover:-translate-y-0.5 hover:bg-marca-50">
                        Abrir el editor <x-icono nombre="flecha-derecha" clase="size-4" />
                    </a>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Anuncio</h3>
                    <p class="mt-1 text-sm text-stone-500">Una franja delgada arriba de todo, en todas las páginas. Ideal para promociones u horarios. Déjelo vacío para no mostrarla.</p>
                    <x-campo nombre="vitrina[anuncio]" etiqueta="Texto del anuncio" :valor="$v('anuncio', $p->anuncio)" class="mt-4"
                        :maxlength="P::LARGOS['anuncio']" placeholder="Envío gratis en compras desde Q300" data-texto-previa="anuncio" />
                </section>
            </div>

            {{-- ============ PRODUCTOS ============ --}}
            <div id="productos" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Productos</h2>
                <section class="tarjeta p-6">
                    <div class="grid gap-6 sm:grid-cols-2">
                        <fieldset>
                            <legend class="etiqueta">Forma de las fotos</legend>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @foreach (P::OPCIONES['foto_producto'] as $valor => $etiqueta)
                                    <label class="group cursor-pointer">
                                        <input type="radio" name="vitrina[foto_producto]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('foto_producto') === $valor) data-campo-previa="foto_producto">
                                        <span class="flex items-center gap-2.5 rounded-lg bg-white px-3 py-2.5 text-sm text-stone-800 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                            <span class="w-5 shrink-0 rounded-sm {{ match ($valor) { 'vertical' => 'aspect-4/5 bg-stone-300', 'horizontal' => 'aspect-4/3 bg-stone-300', 'cuadrada' => 'aspect-square bg-stone-300', default => 'aspect-square border border-dashed border-stone-400' } }}" aria-hidden="true"></span>
                                            {{ $etiqueta }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="ayuda">Use la forma de la mayoría de sus fotos para que nada se recorte de más.</p>
                        </fieldset>
                        <div class="space-y-5">
                            <fieldset>
                                <legend class="etiqueta">Productos por fila en computadora</legend>
                                <div class="mt-2 flex gap-2">
                                    @foreach (P::OPCIONES['columnas'] as $valor => $etiqueta)
                                        <label class="group flex-1 cursor-pointer">
                                            <input type="radio" name="vitrina[columnas]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('columnas') === (string) $valor) data-campo-previa="columnas">
                                            <span class="block rounded-lg bg-white px-3 py-2.5 text-center text-sm text-stone-800 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">{{ $etiqueta }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="ayuda">En el teléfono siempre se ven dos.</p>
                            </fieldset>
                            <label class="flex items-start gap-3 text-sm text-stone-700">
                                <input type="hidden" name="vitrina[mostrar_descripcion]" value="0">
                                <input type="checkbox" name="vitrina[mostrar_descripcion]" value="1" class="mt-0.5 size-4 rounded accent-marca-700"
                                    @checked($v('mostrar_descripcion', $p->mostrarDescripcion)) data-campo-previa="mostrar_descripcion">
                                <span><span class="font-medium text-stone-900">Mostrar la descripción corta</span><span class="block text-xs text-stone-500">Debajo del nombre, en dos líneas como máximo.</span></span>
                            </label>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ============ LOGO, PIE Y REDES ============ --}}
            <div id="contacto" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Logo, pie y redes</h2>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Logo</h3>
                    <p class="mt-1 text-sm text-stone-500">JPG, PNG o WebP de hasta 5 MB. Al elegirlo se abre el editor: quite los márgenes, acérquelo y muévalo hasta que quede como quiere. Se guarda en PNG, así que un fondo transparente se conserva. Sin logo, se muestra la inicial y el nombre de su tienda.</p>

                    <div class="mt-4 grid gap-5 lg:grid-cols-[1fr_16rem]">
                        <div>
                            <p class="etiqueta">Así se verá en el encabezado</p>
                            <div data-logo-vista class="mt-2 grid gap-2">
                                @foreach (['claro' => 'bg-white ring-1 ring-stone-200', 'oscuro' => 'bg-stone-800'] as $fondo => $clases)
                                    <div class="flex h-20 items-center gap-3 rounded-xl px-4 {{ $clases }}">
                                        <span data-logo-muestra class="flex min-w-0 items-center">
                                            @if ($logo)
                                                <img src="{{ $almacen->url($logo, 800) }}" alt="Logo actual{{ $fondo === 'oscuro' ? ' sobre fondo de color' : '' }}" data-logo-imagen
                                                    class="{{ $p->claseLogo() }} w-auto object-contain">
                                            @else
                                                <span class="text-sm text-stone-400">Sin logo: se muestra el nombre de su tienda</span>
                                            @endif
                                        </span>
                                        <span class="ml-auto flex gap-2" aria-hidden="true">
                                            <span class="h-2 w-10 rounded-full {{ $fondo === 'oscuro' ? 'bg-white/30' : 'bg-stone-200' }}"></span>
                                            <span class="h-2 w-6 rounded-full {{ $fondo === 'oscuro' ? 'bg-white/30' : 'bg-stone-200' }}"></span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                            <p class="ayuda">Arriba, las plantillas clásica y minimalista; abajo, la moderna, que lleva el encabezado de su color.</p>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="campo-logo" class="etiqueta">{{ $logo ? 'Reemplazar el logo' : 'Subir un logo' }}</label>
                                <input id="campo-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-editor-logo data-aviso-logo="aviso-logo"
                                    class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                                <p id="aviso-logo" hidden class="error-campo" role="alert"></p>
                                @error('logo')<p class="error-campo">{{ $message }}</p>@enderror
                                @if ($logo)
                                    <button type="button" data-logo-ajustar-actual="{{ $almacen->url($logo, 1600) }}" class="boton boton-secundario boton-chico mt-3">
                                        <x-icono nombre="pincel" clase="size-4" /> Ajustar el logo actual
                                    </button>
                                    <label class="mt-3 flex items-center gap-2 text-xs text-stone-600">
                                        <input type="checkbox" name="quitar_logo" value="1" class="size-4 rounded accent-marca-700"> Quitar el logo
                                    </label>
                                @endif
                            </div>

                            <fieldset>
                                <legend class="etiqueta">Tamaño en el encabezado</legend>
                                <div class="mt-2 grid grid-cols-3 gap-2">
                                    @foreach (P::OPCIONES['logo_tamano'] as $valor => $etiqueta)
                                        <label class="flex cursor-pointer items-center justify-center rounded-lg px-2 py-2 text-xs font-medium text-stone-700 ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:text-marca-800 has-checked:ring-marca-400">
                                            <input type="radio" name="vitrina[logo_tamano]" value="{{ $valor }}" class="sr-only" @checked($opcion('logo_tamano') === $valor)>
                                            {{ $etiqueta }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('vitrina.logo_tamano')<p class="error-campo">{{ $message }}</p>@enderror
                            </fieldset>
                        </div>
                    </div>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Pie de página</h3>
                    <fieldset class="mt-4">
                        <legend class="sr-only">Color del pie</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (P::OPCIONES['pie'] as $valor => $etiqueta)
                                <label class="group cursor-pointer">
                                    <input type="radio" name="vitrina[pie]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('pie') === $valor) data-campo-previa="pie">
                                    <span class="flex items-center gap-2.5 rounded-lg bg-white px-3 py-2.5 text-sm text-stone-800 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                        <span class="size-5 shrink-0 rounded {{ match ($valor) { 'oscuro' => 'bg-stone-900', 'tenue' => 'bg-tienda/15 ring-1 ring-tienda/20', default => 'bg-white ring-1 ring-stone-300' } }}" aria-hidden="true"></span>
                                        {{ $etiqueta }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <label class="mt-5 flex items-start gap-3 text-sm text-stone-700">
                        <input type="hidden" name="mostrar_marca_plataforma" value="0">
                        <input type="checkbox" name="mostrar_marca_plataforma" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('mostrar_marca_plataforma', $apariencia->mostrar_marca_plataforma))>
                        <span><span class="font-medium text-stone-900">Mostrar «Tienda creada con {{ config('app.name') }}»</span><span class="block text-xs text-stone-500">Un enlace discreto al pie de su vitrina.</span></span>
                    </label>
                    @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::QuitarMarca])
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Redes sociales y WhatsApp</h3>
                    <p class="mt-1 text-sm text-stone-500">Pegue el enlace completo de cada perfil (empieza con https://). Aparecen en el pie de página.</p>
                    @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::RedesYWhatsApp])
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach (P::REDES as $red => [$nombreRed, $sitios])
                            <x-campo :nombre="'vitrina[redes]['.$red.']'" :etiqueta="$nombreRed" :valor="old('vitrina.redes.'.$red, $p->redes[$red] ?? null)"
                                tipo="url" :maxlength="P::LARGOS['red']" :placeholder="'https://'.$sitios[0].'/su-tienda'" />
                        @endforeach
                    </div>
                    <label class="mt-6 flex items-start gap-3 text-sm text-stone-700">
                        <input type="hidden" name="vitrina[whatsapp_flotante]" value="0">
                        <input type="checkbox" name="vitrina[whatsapp_flotante]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($v('whatsapp_flotante', $p->whatsappFlotante))>
                        <span>
                            <span class="font-medium text-stone-900">Botón flotante «Escríbanos» por WhatsApp</span>
                            @if ($tieneWhatsApp)
                                <span class="block text-xs text-stone-500">Abre un chat con el teléfono de su tienda, {{ $tiendaActiva->telefono }}.</span>
                            @else
                                <span class="block text-xs text-acento-700">Para que aparezca, registre un teléfono de Guatemala en <a href="{{ route('panel.tienda.edit') }}" class="font-medium underline">Datos de la tienda</a>.</span>
                            @endif
                        </span>
                    </label>
                    <label class="mt-4 flex items-start gap-3 text-sm text-stone-700">
                        <input type="hidden" name="vitrina[mostrar_ubicaciones]" value="0">
                        <input type="checkbox" name="vitrina[mostrar_ubicaciones]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($v('mostrar_ubicaciones', $p->mostrarUbicaciones))>
                        <span>
                            <span class="font-medium text-stone-900">Página «Nuestras ubicaciones»</span>
                            <span class="block text-xs text-stone-500">
                                Un mapa con su ubicación de <a href="{{ route('panel.tienda.edit') }}" class="font-medium underline">Datos de la tienda</a>
                                y sus tiendas físicas de <a href="{{ route('panel.envios.index') }}" class="font-medium underline">Envíos → Puntos de retiro</a>, con enlace en el menú.
                                Desmárquelo si vende solo en línea y no tiene local.
                            </span>
                        </span>
                    </label>
                </section>
            </div>
        </div>

        {{-- ============ VISTA PREVIA ============ --}}
        <aside class="xl:sticky xl:top-16">
            <div class="tarjeta overflow-hidden">
                <p class="flex items-center justify-between border-b border-stone-100 px-5 py-3 text-xs font-semibold tracking-wider text-stone-400 uppercase">
                    Vista previa <span class="font-normal tracking-normal normal-case">se actualiza al escribir</span>
                </p>
                <div class="bg-stone-100 p-4">
                    @include('panel.apariencia.vista-previa')
                </div>
                <div class="border-t border-stone-100 p-5">
                    <x-boton class="w-full" data-texto-enviando="Guardando…">Guardar apariencia</x-boton>
                    <p class="mt-2 text-center text-xs text-stone-500">Sus compradores verán los cambios al guardar.</p>
                </div>
            </div>
        </aside>

        {{-- Íconos de las ventajas, para que la vista previa los copie sin construir HTML. --}}
        @foreach ($iconosPrevia as $icono)
            <template data-plantilla-icono="{{ $icono }}"><x-icono :nombre="$icono" clase="size-3.5" /></template>
        @endforeach
    </form>
    <x-editor-logo />
</x-layouts.panel>
