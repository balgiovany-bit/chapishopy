{{--
    Pestaña Logo del editor. El archivo no viaja con el guardado: al elegirlo se
    abre el editor de logo (editor-logo.js), se sube ajustado y su public_id
    queda en apariencia[logo]. La tienda lo usa al pulsar «Guardar y aplicar cambios».
--}}
@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@php
    $p = $ajustesTienda['personalizacion'];
    $logo = $ajustesTienda['logo'];
@endphp
{{-- data-colores-tienda: el editor le pone los colores elegidos, así las muestras usan los de la tienda. --}}
<div class="space-y-7 p-4" data-colores-tienda>
    <section>
        <h3 class="text-sm font-semibold text-stone-900">Logo</h3>
        <p class="mt-0.5 text-xs text-stone-500">JPG, PNG o WebP de hasta 5 MB. Al elegirlo puede quitar los márgenes, acercarlo y moverlo. Un fondo transparente se conserva. Sin logo se muestra el nombre de su tienda.</p>

        <input type="hidden" name="apariencia[logo]" value="{{ $logo['public_id'] ?? '' }}" data-logo-valor>
        <div data-logo-vista class="mt-3 grid gap-2">
            @foreach (['claro' => 'bg-white ring-1 ring-stone-200', 'oscuro' => 'bg-tienda'] as $fondo => $clases)
                <div class="flex min-h-20 items-center gap-3 rounded-xl p-3 {{ $clases }}">
                    <span data-logo-muestra data-fondo-muestra="{{ $fondo }}" class="flex min-w-0 items-center">
                        @if ($logo)
                            <img src="{{ $logo['url'] }}" alt="Logo{{ $fondo === 'oscuro' ? ' sobre fondo de color' : '' }}" data-logo-imagen class="{{ $p->claseLogo() }}">
                        @else
                            <span class="text-xs {{ $fondo === 'oscuro' ? 'text-stone-400' : 'text-stone-500' }}">Sin logo: se muestra el nombre</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
        <p class="ayuda">Arriba, las plantillas clásica y minimalista; abajo, la moderna, con el encabezado de su color.</p>

        <div class="mt-4 space-y-3">
            <div>
                <label for="editor-logo" class="etiqueta">Subir un logo</label>
                {{-- Sin name: el archivo se sube aparte, nunca con el guardado. --}}
                <input id="editor-logo" type="file" accept="image/jpeg,image/png,image/webp" data-editor-logo data-aviso-logo="aviso-editor-logo" data-subir-logo
                    class="mt-1.5 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                <p id="aviso-editor-logo" hidden class="error-campo" role="alert"></p>
                <p data-logo-subiendo hidden class="mt-1.5 text-xs font-medium text-stone-500" role="status">Subiendo el logo…</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" data-logo-ajustar-actual="{{ $logo['grande'] ?? '' }}" @if (! $logo) hidden @endif class="boton boton-secundario boton-chico">
                    <x-icono nombre="pincel" clase="size-4" /> Ajustar el logo
                </button>
                <button type="button" data-quitar-fondo="{{ route('panel.editor.logo-sin-fondo') }}" @if (! $logo) hidden @endif class="boton boton-secundario boton-chico">
                    <x-icono nombre="destellos" clase="size-4" /> Quitar el fondo
                </button>
                <button type="button" data-quitar-logo @if (! $logo) hidden @endif class="boton boton-secundario boton-chico text-red-700">
                    <x-icono nombre="basura" clase="size-4" /> Quitar el logo
                </button>
            </div>
            <p class="ayuda">«Quitar el fondo» vuelve transparente un fondo de un solo color y recorta el margen sobrante. Se aplica al guardar y se puede deshacer.</p>
            <p data-logo-procesando hidden class="text-xs font-medium text-stone-500" role="status">Quitando el fondo…</p>
        </div>
    </section>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Tamaño en el encabezado</legend>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach (P::OPCIONES['logo_tamano'] as $valor => $etiqueta)
                <label class="group cursor-pointer">
                    <input type="radio" name="apariencia[vitrina][logo_tamano]" value="{{ $valor }}" class="peer sr-only" @checked($p->logoTamano === $valor)>
                    <span class="{{ $claseOpcion }} justify-center text-xs">{{ $etiqueta }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    @foreach ([
        'logo_forma' => ['Forma', 'El círculo luce mejor con logos cuadrados.', 'logoForma', 3],
        'logo_marco' => ['Placa detrás del logo', 'Ayuda a que un logo con fondo propio se vea como un sello.', 'logoMarco', 4],
        'logo_contorno' => ['Contorno', null, 'logoContorno', 3],
        'logo_contorno_color' => ['Color del contorno', null, 'logoContornoColor', 4],
    ] as $campo => [$titulo, $ayuda, $propiedad, $columnas])
        <fieldset>
            <legend class="text-sm font-semibold text-stone-900">{{ $titulo }}</legend>
            @if ($ayuda)
                <p class="mt-0.5 text-xs text-stone-500">{{ $ayuda }}</p>
            @endif
            <div @class(['mt-3 grid gap-2', 'grid-cols-3' => $columnas === 3, 'grid-cols-2' => $columnas === 4])>
                @foreach (P::OPCIONES[$campo] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][{{ $campo }}]" value="{{ $valor }}" class="peer sr-only"
                            data-clase-logo="{{ P::CLASES_LOGO[$campo][$valor] }}" @checked($p->{$propiedad} === $valor)>
                        <span class="{{ $claseOpcion }} h-full justify-center gap-1.5 text-center text-xs">
                            @if ($campo === 'logo_contorno_color')
                                <span class="size-3.5 shrink-0 rounded-full ring-1 ring-stone-300 {{ ['tienda' => 'bg-tienda', 'secundario' => 'bg-tienda-secundario', 'blanco' => 'bg-white', 'oscuro' => 'bg-stone-900'][$valor] }}" aria-hidden="true"></span>
                            @endif
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach

    <section class="space-y-5 border-t border-stone-200 pt-6">
        <div>
            <h3 class="text-sm font-semibold text-stone-900">Encabezado</h3>
            <p class="mt-0.5 text-xs text-stone-500">La franja de arriba con el logo, el buscador, la cuenta y el carrito. Se puede usar cualquiera con cualquier plantilla.</p>
        </div>
        @foreach (['encabezado' => ['Estilo', 'encabezado', 'grid-cols-2'], 'encabezado_al_bajar' => ['Al bajar por la página', 'encabezadoAlBajar', 'grid-cols-3'], 'encabezado_portada' => ['Sobre la portada del inicio', 'encabezadoPortada', 'grid-cols-2']] as $campo => [$titulo, $propiedad, $rejilla])
            <fieldset>
                <legend class="text-xs font-semibold text-stone-700">{{ $titulo }}</legend>
                <div class="mt-2 grid gap-2 {{ $rejilla }}">
                    @foreach (P::OPCIONES[$campo] as $valor => $etiqueta)
                        <label class="group cursor-pointer">
                            <input type="radio" name="apariencia[vitrina][{{ $campo }}]" value="{{ $valor }}" class="peer sr-only" @checked($p->{$propiedad} === $valor)>
                            <span class="{{ $claseOpcion }} h-full justify-center text-center text-xs">{{ $etiqueta }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <p class="ayuda -mt-3">«Transparente» se ve en el inicio cuando la primera sección es una portada con la foto de fondo, de borde a borde: el encabezado va sobre la foto con letras blancas y toma su color al bajar.</p>
        <label class="flex items-start gap-3 text-sm text-stone-700">
            <input type="hidden" name="apariencia[vitrina][nombre_con_logo]" value="0">
            <input type="checkbox" name="apariencia[vitrina][nombre_con_logo]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->nombreConLogo)>
            <span><span class="font-medium text-stone-900">Mostrar el nombre junto al logo</span><span class="block text-xs text-stone-500">Útil si su logo es solo un dibujo. En el teléfono se ve solo el logo.</span></span>
        </label>
    </section>

    <section>
        <h3 class="text-sm font-semibold text-stone-900">Anuncio</h3>
        <p class="mt-0.5 text-xs text-stone-500">Una franja delgada arriba de todo, en todas las páginas: promociones u horarios. Vacía, no se muestra.</p>
        <x-campo nombre="apariencia[vitrina][anuncio]" id="editor-anuncio" etiqueta="Texto del anuncio" :valor="$p->anuncio" class="mt-3"
            :maxlength="P::LARGOS['anuncio']" placeholder="Envío gratis en compras desde Q300" />
        <x-campo nombre="apariencia[vitrina][anuncio_2]" id="editor-anuncio-2" etiqueta="Segundo mensaje" :valor="$p->anuncio2" class="mt-3"
            :maxlength="P::LARGOS['anuncio_2']" placeholder="Pague con tarjeta o transferencia" />
        <x-campo nombre="apariencia[vitrina][anuncio_3]" id="editor-anuncio-3" etiqueta="Tercer mensaje" :valor="$p->anuncio3" class="mt-3"
            :maxlength="P::LARGOS['anuncio_3']" placeholder="Abierto de lunes a sábado" />
        <p class="ayuda">Con más de un mensaje se turnan cada cinco segundos.</p>
        <fieldset class="mt-4">
            <legend class="text-xs font-semibold text-stone-700">Color de la franja</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['anuncio_color'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][anuncio_color]" value="{{ $valor }}" class="peer sr-only" @checked($p->anuncioColor === $valor)>
                        <span class="{{ $claseOpcion }} text-xs">
                            <span class="h-3 w-6 shrink-0 rounded-sm ring-1 ring-stone-300 {{ P::desdeArreglo(['anuncio_color' => $valor])->claseAnuncio() }}" aria-hidden="true"></span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </section>
</div>
