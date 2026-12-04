{{-- Pestaña Ficha del editor (04/12/2026): garantías, pestañas, envíos y productos relacionados de la ficha de producto. --}}
@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@php
    $p = $ajustesTienda['personalizacion'];
@endphp
<div class="space-y-7 p-4">
    <p class="rounded-lg bg-stone-50 px-3 py-2.5 text-xs text-stone-600 ring-1 ring-stone-200">
        Esto cambia la página de cada producto, no la portada: guarde los cambios y abra un producto de su tienda para verlo.
    </p>

    <section>
        <h3 class="text-sm font-semibold text-stone-900">Garantías bajo el botón de compra</h3>
        <p class="mt-0.5 text-xs text-stone-500">
            Hasta {{ P::MAXIMO_INSIGNIAS }} frases cortas con su ícono. Si las deja vacías se muestran las de siempre:
            envíos a toda Guatemala y precio con IVA y factura electrónica.
        </p>
        <div class="mt-3 space-y-2.5">
            @for ($i = 0; $i < P::MAXIMO_INSIGNIAS; $i++)
                @php($insignia = $p->insignias[$i] ?? ['icono' => array_key_first(P::ICONOS_VENTAJA), 'texto' => ''])
                <div class="flex items-center gap-2">
                    <label for="editor-insignia-{{ $i }}-icono" class="sr-only">Ícono de la garantía {{ $i + 1 }}</label>
                    <select id="editor-insignia-{{ $i }}-icono" name="apariencia[vitrina][insignias][{{ $i }}][icono]" class="entrada mt-0 w-32 shrink-0">
                        @foreach (P::ICONOS_VENTAJA as $icono => $etiqueta)
                            <option value="{{ $icono }}" @selected($insignia['icono'] === $icono)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <label for="editor-insignia-{{ $i }}-texto" class="sr-only">Texto de la garantía {{ $i + 1 }}</label>
                    <input id="editor-insignia-{{ $i }}-texto" type="text" name="apariencia[vitrina][insignias][{{ $i }}][texto]" value="{{ $insignia['texto'] }}"
                        maxlength="{{ P::LARGOS['insignia'] }}" class="entrada mt-0 min-w-0 flex-1"
                        placeholder="{{ ['Entrega en 24 horas en la capital', 'Garantía de 30 días', 'Pago seguro'][$i] ?? '' }}">
                </div>
            @endfor
        </div>
    </section>

    <label class="flex items-start gap-3 text-sm text-stone-700">
        <input type="hidden" name="apariencia[vitrina][ficha_pestanas]" value="0">
        <input type="checkbox" name="apariencia[vitrina][ficha_pestanas]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->fichaPestanas)>
        <span>
            <span class="font-medium text-stone-900">Información en pestañas</span>
            <span class="block text-xs text-stone-500">Descripción, Especificaciones, Detalles y Envíos y devoluciones, cada una en su pestaña en vez de una debajo de otra.</span>
        </span>
    </label>

    <div>
        <label for="editor-ficha-envios" class="etiqueta">Envíos y devoluciones <span class="font-normal text-stone-400">(opcional)</span></label>
        <textarea id="editor-ficha-envios" name="apariencia[vitrina][ficha_envios]" rows="4" maxlength="{{ P::LARGOS['ficha_envios'] }}" class="entrada"
            placeholder="Por ejemplo: enviamos de lunes a viernes. Si el producto llega dañado, lo cambiamos dentro de 7 días.">{{ $p->fichaEnvios }}</textarea>
        <p class="ayuda">Aparece en todos sus productos. Hasta {{ P::LARGOS['ficha_envios'] }} caracteres.</p>
    </div>

    <section class="space-y-3">
        <label class="flex items-start gap-3 text-sm text-stone-700">
            <input type="hidden" name="apariencia[vitrina][ficha_relacionados]" value="0">
            <input type="checkbox" name="apariencia[vitrina][ficha_relacionados]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->fichaRelacionados)>
            <span>
                <span class="font-medium text-stone-900">Productos relacionados</span>
                <span class="block text-xs text-stone-500">Una fila de productos de la misma categoría al pie de la ficha.</span>
            </span>
        </label>
        <x-campo nombre="apariencia[vitrina][relacionados_titulo]" id="editor-relacionados-titulo" etiqueta="Título de la fila" :valor="$p->relacionadosTitulo"
            :maxlength="P::LARGOS['relacionados_titulo']" placeholder="También le puede interesar" />
    </section>
</div>
