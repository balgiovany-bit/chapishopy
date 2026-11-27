@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@use('App\Servicios\Vitrina\TemaVitrina')
@php
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $p = $personalizacion;
    $banner = $apariencia->banner_public_id;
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
    });
    // Cuatro filas de ventajas: las guardadas y el resto vacías.
    $ventajas = array_pad($p->ventajas, P::MAXIMO_VENTAJAS, ['icono' => 'camion', 'texto' => '']);
    $secciones = $p->seccionesParaEditar();
    $iconosPrevia = array_keys(P::ICONOS_VENTAJA);
    $navegacion = ['estilo' => 'Estilo', 'portada' => 'Portada', 'secciones' => 'Secciones', 'productos' => 'Productos', 'contacto' => 'Logo, pie y redes'];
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

            {{-- ============ PORTADA ============ --}}
            <div id="portada" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Portada</h2>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Lo primero que ven sus compradores</h3>
                    <p class="mt-1 text-sm text-stone-500">Deje en blanco lo que no quiera cambiar: se usará el nombre de su tienda y un texto sencillo.</p>

                    <fieldset class="mt-5">
                        <legend class="etiqueta">Estilo de la portada</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach (['suave' => 'Fondo claro con un toque de su color. Descansa la vista.', 'intensa' => 'Bloque de su color principal. Llama más la atención.'] as $valor => $ayuda)
                                <label class="group cursor-pointer">
                                    <input type="radio" name="vitrina[portada_estilo]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('portada_estilo') === $valor) data-campo-previa="portada_estilo">
                                    <span class="flex h-full items-start gap-3 rounded-xl bg-white p-3.5 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                        <span class="mt-0.5 h-8 w-12 shrink-0 rounded-md {{ $valor === 'suave' ? 'bg-tienda/10 ring-1 ring-tienda/20' : 'bg-tienda' }}" aria-hidden="true"></span>
                                        <span><span class="block text-sm font-semibold text-stone-900">{{ P::OPCIONES['portada_estilo'][$valor] }}</span><span class="block text-xs text-stone-500">{{ $ayuda }}</span></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="ayuda">En la plantilla minimalista la portada siempre es sobria.</p>
                    </fieldset>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <x-campo nombre="vitrina[portada_antetitulo]" etiqueta="Texto pequeño sobre el título" :valor="$v('portada_antetitulo', $p->portadaAntetitulo)"
                            :maxlength="P::LARGOS['portada_antetitulo']" placeholder="Por ejemplo: Hecho a mano en Guatemala" data-texto-previa="portada_antetitulo" />
                        <x-campo nombre="vitrina[portada_boton]" etiqueta="Texto del botón" :valor="$v('portada_boton', $p->portadaBoton)"
                            :maxlength="P::LARGOS['portada_boton']" placeholder="Ver productos" data-texto-previa="portada_boton" />
                        <x-campo nombre="vitrina[portada_titulo]" etiqueta="Título" :valor="$v('portada_titulo', $p->portadaTitulo)" class="sm:col-span-2"
                            :maxlength="P::LARGOS['portada_titulo']" :placeholder="$tiendaActiva->nombre" data-texto-previa="portada_titulo" />
                        <x-campo nombre="vitrina[portada_subtitulo]" etiqueta="Frase de bienvenida" :valor="$v('portada_subtitulo', $p->portadaSubtitulo)" class="sm:col-span-2"
                            :maxlength="P::LARGOS['portada_subtitulo']" placeholder="Encuentre lo que busca y páguelo en quetzales, con IVA incluido." data-texto-previa="portada_subtitulo" />
                    </div>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Imagen de portada</h3>
                    <p class="mt-1 text-sm text-stone-500">JPG, PNG o WebP de hasta 5 MB, horizontal (por ejemplo 1600 × 900). Con el estilo suave se muestra al lado del texto.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-[14rem_1fr] sm:items-start">
                        <div class="grid h-32 place-items-center overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                            @if ($banner)
                                <img src="{{ $almacen->url($banner, 600) }}" alt="Imagen de portada actual" class="size-full object-cover">
                            @else
                                <span class="flex flex-col items-center gap-1 text-xs text-stone-400"><x-icono nombre="foto" clase="size-7" /> Sin imagen</span>
                            @endif
                        </div>
                        <div>
                            <label for="campo-banner" class="etiqueta">{{ $banner ? 'Reemplazar la imagen' : 'Subir una imagen' }}</label>
                            <input id="campo-banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp"
                                class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                            @error('banner')<p class="error-campo">{{ $message }}</p>@enderror
                            @if ($banner)
                                <label class="mt-3 flex items-center gap-2 text-xs text-stone-600">
                                    <input type="checkbox" name="quitar_banner" value="1" class="size-4 rounded accent-marca-700"> Quitar la imagen de portada
                                </label>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Anuncio</h3>
                    <p class="mt-1 text-sm text-stone-500">Una franja delgada arriba de todo, en todas las páginas. Ideal para promociones u horarios. Déjelo vacío para no mostrarla.</p>
                    <x-campo nombre="vitrina[anuncio]" etiqueta="Texto del anuncio" :valor="$v('anuncio', $p->anuncio)" class="mt-4"
                        :maxlength="P::LARGOS['anuncio']" placeholder="Envío gratis en compras desde Q300" data-texto-previa="anuncio" />
                </section>
            </div>

            {{-- ============ SECCIONES ============ --}}
            <div id="secciones" class="scroll-mt-16 space-y-6">
                <h2 class="text-lg font-semibold text-stone-900">Secciones de la portada</h2>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Qué se muestra y en qué orden</h3>
                    <p class="mt-1 text-sm text-stone-500">Marque las secciones que quiere mostrar y ordénelas con las flechas.</p>
                    @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::SeccionesPortada])
                    <ol class="mt-5 divide-y divide-stone-100 rounded-xl ring-1 ring-stone-200" data-lista-secciones>
                        @foreach ($secciones as $indice => $clave)
                            <li class="flex items-center gap-3 bg-white px-4 py-3 first:rounded-t-xl last:rounded-b-xl" data-seccion="{{ $clave }}">
                                <label class="flex flex-1 items-center gap-3 text-sm font-medium text-stone-800">
                                    <input type="hidden" name="vitrina[secciones][{{ $clave }}][visible]" value="0">
                                    <input type="checkbox" name="vitrina[secciones][{{ $clave }}][visible]" value="1" class="size-4 rounded accent-marca-700"
                                        @checked(old("vitrina.secciones.{$clave}.visible", $p->muestra($clave))) data-campo-previa="secciones">
                                    {{ P::SECCIONES[$clave] }}
                                </label>
                                <label class="sr-only" for="orden-{{ $clave }}">Posición de {{ P::SECCIONES[$clave] }}</label>
                                <select id="orden-{{ $clave }}" name="vitrina[secciones][{{ $clave }}][orden]" class="entrada mt-0 w-20 py-1.5" data-orden-seccion>
                                    @foreach (range(1, count(P::SECCIONES)) as $posicion)
                                        <option value="{{ $posicion }}" @selected((int) old("vitrina.secciones.{$clave}.orden", $indice + 1) === $posicion)>{{ $posicion }}</option>
                                    @endforeach
                                </select>
                                <span class="hidden gap-1" data-flechas-seccion>
                                    <button type="button" class="boton boton-fantasma boton-chico px-2" data-subir-seccion aria-label="Subir {{ P::SECCIONES[$clave] }}"><x-icono nombre="arriba" clase="size-4" /></button>
                                    <button type="button" class="boton boton-fantasma boton-chico px-2" data-bajar-seccion aria-label="Bajar {{ P::SECCIONES[$clave] }}"><x-icono nombre="abajo" clase="size-4" /></button>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Ventajas de comprar aquí</h3>
                    <p class="mt-1 text-sm text-stone-500">Hasta {{ P::MAXIMO_VENTAJAS }} frases cortas con un ícono. Deje vacía una fila para no mostrarla.</p>
                    @error('vitrina.ventajas')<p class="error-campo">{{ $message }}</p>@enderror
                    <div class="mt-5 space-y-3">
                        @foreach ($ventajas as $i => $ventaja)
                            <div class="grid gap-2 sm:grid-cols-[11rem_1fr]">
                                <div>
                                    <label for="ventaja-icono-{{ $i }}" class="sr-only">Ícono de la ventaja {{ $i + 1 }}</label>
                                    <select id="ventaja-icono-{{ $i }}" name="vitrina[ventajas][{{ $i }}][icono]" class="entrada mt-0" data-ventaja-icono="{{ $i }}">
                                        @foreach (P::ICONOS_VENTAJA as $icono => $nombreIcono)
                                            <option value="{{ $icono }}" @selected(old("vitrina.ventajas.{$i}.icono", $ventaja['icono']) === $icono)>{{ $nombreIcono }}</option>
                                        @endforeach
                                    </select>
                                    @error("vitrina.ventajas.{$i}.icono")<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="ventaja-texto-{{ $i }}" class="sr-only">Texto de la ventaja {{ $i + 1 }}</label>
                                    <input id="ventaja-texto-{{ $i }}" type="text" name="vitrina[ventajas][{{ $i }}][texto]" value="{{ old("vitrina.ventajas.{$i}.texto", $ventaja['texto']) }}"
                                        maxlength="{{ P::LARGOS['ventaja'] }}" class="entrada mt-0 {{ $errors->has("vitrina.ventajas.{$i}.texto") ? 'entrada-error' : '' }}"
                                        placeholder="{{ ['Envíos a todo el país', 'Compra segura', 'Factura electrónica', 'Atención por WhatsApp'][$i] ?? '' }}" data-ventaja-texto="{{ $i }}">
                                    @error("vitrina.ventajas.{$i}.texto")<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="tarjeta p-6">
                    <h3 class="text-base font-semibold text-stone-900">Sobre nosotros</h3>
                    <p class="mt-1 text-sm text-stone-500">Cuente en pocas líneas quiénes son. La confianza vende. Texto simple: los saltos de línea se respetan.</p>
                    <div class="mt-5 space-y-5">
                        <x-campo nombre="vitrina[nosotros_titulo]" etiqueta="Título" :valor="$v('nosotros_titulo', $p->nosotrosTitulo)"
                            :maxlength="P::LARGOS['nosotros_titulo']" placeholder="Sobre nosotros" />
                        <div>
                            <label for="campo-nosotros-texto" class="etiqueta">Texto</label>
                            <textarea id="campo-nosotros-texto" name="vitrina[nosotros_texto]" rows="5" maxlength="{{ P::LARGOS['nosotros_texto'] }}"
                                class="entrada {{ $errors->has('vitrina.nosotros_texto') ? 'entrada-error' : '' }}"
                                placeholder="Somos una familia de caficultores de Antigua Guatemala…">{{ $v('nosotros_texto', $p->nosotrosTexto) }}</textarea>
                            @error('vitrina.nosotros_texto')<p class="error-campo">{{ $message }}</p>@else<p class="ayuda">Hasta {{ P::LARGOS['nosotros_texto'] }} caracteres. Recuerde marcar «Sobre nosotros» en la lista de secciones.</p>@enderror
                        </div>
                    </div>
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
                    <p class="mt-1 text-sm text-stone-500">JPG, PNG o WebP de hasta 5 MB. Se ve mejor con fondo transparente (PNG). Sin logo, se muestra la inicial y el nombre de su tienda.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-[10rem_1fr] sm:items-start">
                        <div class="grid h-24 place-items-center overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                            @if ($logo)
                                <img src="{{ $almacen->url($logo, 600) }}" alt="Logo actual" class="size-full object-contain p-3">
                            @else
                                <span class="flex flex-col items-center gap-1 text-xs text-stone-400"><x-icono nombre="foto" clase="size-7" /> Sin logo</span>
                            @endif
                        </div>
                        <div>
                            <label for="campo-logo" class="etiqueta">{{ $logo ? 'Reemplazar el logo' : 'Subir un logo' }}</label>
                            <input id="campo-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp"
                                class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                            @error('logo')<p class="error-campo">{{ $message }}</p>@enderror
                            @if ($logo)
                                <label class="mt-3 flex items-center gap-2 text-xs text-stone-600">
                                    <input type="checkbox" name="quitar_logo" value="1" class="size-4 rounded accent-marca-700"> Quitar el logo
                                </label>
                            @endif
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
</x-layouts.panel>
