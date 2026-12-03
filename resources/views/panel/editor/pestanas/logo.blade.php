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
<div class="space-y-7 p-4">
    <section>
        <h3 class="text-sm font-semibold text-stone-900">Logo</h3>
        <p class="mt-0.5 text-xs text-stone-500">JPG, PNG o WebP de hasta 5 MB. Al elegirlo puede quitar los márgenes, acercarlo y moverlo. Un fondo transparente se conserva. Sin logo se muestra el nombre de su tienda.</p>

        <input type="hidden" name="apariencia[logo]" value="{{ $logo['public_id'] ?? '' }}" data-logo-valor>
        <div data-logo-vista class="mt-3 grid gap-2">
            @foreach (['claro' => 'bg-white ring-1 ring-stone-200', 'oscuro' => 'bg-stone-800'] as $fondo => $clases)
                <div class="flex h-16 items-center gap-3 rounded-xl px-3 {{ $clases }}">
                    <span data-logo-muestra data-fondo-muestra="{{ $fondo }}" class="flex min-w-0 items-center">
                        @if ($logo)
                            <img src="{{ $logo['url'] }}" alt="Logo{{ $fondo === 'oscuro' ? ' sobre fondo de color' : '' }}" data-logo-imagen class="{{ $p->claseLogo() }} w-auto object-contain">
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
                <button type="button" data-quitar-logo @if (! $logo) hidden @endif class="boton boton-secundario boton-chico text-red-700">
                    <x-icono nombre="basura" clase="size-4" /> Quitar el logo
                </button>
            </div>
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

    <section>
        <h3 class="text-sm font-semibold text-stone-900">Anuncio</h3>
        <p class="mt-0.5 text-xs text-stone-500">Una franja delgada arriba de todo, en todas las páginas: promociones u horarios. Vacía, no se muestra.</p>
        <x-campo nombre="apariencia[vitrina][anuncio]" id="editor-anuncio" etiqueta="Texto del anuncio" :valor="$p->anuncio" class="mt-3"
            :maxlength="P::LARGOS['anuncio']" placeholder="Envío gratis en compras desde Q300" />
    </section>
</div>
