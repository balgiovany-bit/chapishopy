{{-- Pestaña Estilo del editor: lo que antes era la parte «Estilo» y «Productos» de Apariencia. --}}
@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@use('App\Servicios\Vitrina\TemaVitrina')
@php
    $a = $ajustesTienda['apariencia'];
    $p = $ajustesTienda['personalizacion'];
    $opcion = fn (string $campo) => (string) ($p->aArreglo()[$campo] ?? '');
@endphp
{{-- data-colores-tienda: el editor le pone los colores elegidos, así las muestras usan los de la tienda. --}}
<div class="space-y-7 p-4" data-colores-tienda>
    <section>
        <h3 class="text-sm font-semibold text-stone-900">Estilos de un clic</h3>
        <p class="mt-0.5 text-xs text-stone-500">Plantilla, colores, letra y detalles que combinan. Véalo en la vista previa y ajuste lo que quiera abajo.</p>
        <div class="mt-3 grid grid-cols-2 gap-2" data-estilos>
            @foreach (App\Servicios\Vitrina\EstilosVitrina::ESTILOS as $estilo)
                <button type="button" data-estilo="{{ json_encode(App\Servicios\Vitrina\EstilosVitrina::campos($estilo, $ajustesTienda['funciones']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                    data-nombre-estilo="{{ $estilo['nombre'] }}" aria-pressed="false"
                    class="flex flex-col gap-1.5 rounded-lg bg-white px-2.5 py-2 text-left ring-1 ring-stone-200 transition hover:ring-stone-400 aria-pressed:ring-2 aria-pressed:ring-marca-600">
                    <span class="flex items-center gap-2">
                        <span class="flex shrink-0 -space-x-1.5" aria-hidden="true">
                            <span class="size-4.5 rounded-full ring-2 ring-white" data-muestra-color="{{ $estilo['color_primario'] }}"></span>
                            <span class="size-4.5 rounded-full ring-2 ring-white" data-muestra-color="{{ $estilo['color_secundario'] }}"></span>
                        </span>
                        {{-- La letra de muestra solo si el plan la incluye: sin ella, el estilo no cambia la letra. --}}
                        <span @if (in_array(App\Enums\FuncionPlan::TipografiasExtra, $ajustesTienda['funciones'], true)) data-tipografia="{{ $estilo['vitrina']['tipografia'] }}" @endif class="font-titulos truncate text-sm font-semibold text-stone-900">{{ $estilo['nombre'] }}</span>
                    </span>
                    <span class="text-[11px] leading-snug text-stone-500">{{ $estilo['descripcion'] }}</span>
                </button>
            @endforeach
        </div>
    </section>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Plantilla</legend>
        <p class="mt-0.5 text-xs text-stone-500">La forma general de su tienda. Sus productos no se tocan.</p>
        <div class="mt-3 space-y-2">
            @foreach ($ajustesTienda['plantillas'] as $plantilla)
                <label class="group block cursor-pointer">
                    <input type="radio" name="apariencia[plantilla]" value="{{ $plantilla->value }}" class="peer sr-only" @checked($a->plantilla === $plantilla)>
                    <span class="{{ $claseOpcion }} items-start">
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-stone-900">{{ $plantilla->etiqueta() }}</span>
                            <span class="block text-xs leading-snug text-stone-500">{{ $plantilla->descripcion() }}</span>
                        </span>
                        <x-icono nombre="check-circulo" clase="size-5 shrink-0 text-marca-600 opacity-0 transition group-has-checked:opacity-100" />
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <section>
        <h3 class="text-sm font-semibold text-stone-900">Colores</h3>
        <p class="mt-0.5 text-xs text-stone-500">Una paleta pensada para leerse bien, o sus propios colores.</p>
        <div class="mt-3 grid grid-cols-2 gap-2" data-paletas>
            @foreach (TemaVitrina::PALETAS as [$nombre, $principal, $acento])
                <button type="button" data-paleta data-primario="{{ $principal }}" data-secundario="{{ $acento }}" aria-pressed="false"
                    class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-2 text-left text-xs font-medium text-stone-700 ring-1 ring-stone-200 transition hover:ring-stone-400 aria-pressed:ring-2 aria-pressed:ring-marca-600">
                    <span class="flex shrink-0 -space-x-1.5" aria-hidden="true">
                        <span class="size-4.5 rounded-full ring-2 ring-white" data-muestra-color="{{ $principal }}"></span>
                        <span class="size-4.5 rounded-full ring-2 ring-white" data-muestra-color="{{ $acento }}"></span>
                    </span>
                    <span class="truncate">{{ $nombre }}</span>
                </button>
            @endforeach
        </div>
        <div class="mt-4 space-y-3">
            @foreach (['color_primario' => ['Color principal', 'Botones, enlaces y precios.'], 'color_secundario' => ['Color de acento', 'Ofertas y detalles.']] as $campo => [$etiqueta, $ayuda])
                <div>
                    <label for="editor-{{ $campo }}" class="etiqueta">{{ $etiqueta }}</label>
                    <div class="mt-1.5 flex items-center gap-2">
                        <input type="color" value="{{ strtolower($a->{$campo}) }}" data-selector-color="editor-{{ $campo }}"
                            class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border-0 bg-white p-1 ring-1 ring-stone-300" aria-label="Elegir {{ mb_strtolower($etiqueta) }}">
                        <input id="editor-{{ $campo }}" type="text" name="apariencia[{{ $campo }}]" value="{{ $a->{$campo} }}" required maxlength="7"
                            pattern="#[0-9A-Fa-f]{6}" spellcheck="false" autocomplete="off" data-color-hex="{{ $campo }}"
                            class="entrada mt-0 font-mono uppercase" aria-describedby="ayuda-editor-{{ $campo }}">
                    </div>
                    <p id="ayuda-editor-{{ $campo }}" class="ayuda">{{ $ayuda }}</p>
                </div>
            @endforeach
        </div>
        <p class="mt-2 hidden items-start gap-1.5 text-xs font-medium text-acento-700" data-aviso-contraste>
            <x-icono nombre="alerta" clase="size-4 shrink-0" /> Este color es muy claro: los precios se mostrarán en gris oscuro para que se lean.
        </p>
    </section>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Tipografía</legend>
        @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::TipografiasExtra, 'funciones' => $ajustesTienda['funciones'], 'plan' => $ajustesTienda['plan']])
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach (P::OPCIONES['tipografia'] as $valor => $etiqueta)
                <label class="group cursor-pointer">
                    <input type="radio" name="apariencia[vitrina][tipografia]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('tipografia') === $valor)>
                    <span class="{{ $claseOpcion }} h-full">
                        @if ($valor === 'plantilla')
                            <x-icono nombre="capas" clase="size-5 shrink-0 text-stone-400" />
                        @else
                            <span data-tipografia="{{ $valor }}" class="font-titulos w-6 shrink-0 text-xl leading-none text-stone-900" aria-hidden="true">Aa</span>
                        @endif
                        <span class="min-w-0 text-xs font-semibold">{{ $etiqueta }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="grid grid-cols-2 gap-4">
        @foreach (['esquinas' => 'Esquinas', 'fondo' => 'Fondo'] as $campo => $titulo)
            <fieldset>
                <legend class="text-sm font-semibold text-stone-900">{{ $titulo }}</legend>
                <div class="mt-3 space-y-2">
                    @foreach (P::OPCIONES[$campo] as $valor => $etiqueta)
                        <label class="group block cursor-pointer">
                            <input type="radio" name="apariencia[vitrina][{{ $campo }}]" value="{{ $valor }}" class="peer sr-only" @checked($opcion($campo) === $valor)>
                            <span class="{{ $claseOpcion }} text-xs">
                                @if ($campo === 'fondo')
                                    <span data-fondo="{{ $valor }}" class="size-5 shrink-0 rounded bg-fondo-tienda ring-1 ring-stone-300" aria-hidden="true"></span>
                                @else
                                    <span @if ($valor !== 'plantilla') data-esquinas="{{ $valor }}" @endif
                                        class="size-5 shrink-0 {{ $valor === 'plantilla' ? 'rounded border-2 border-dashed border-stone-300' : 'rounded-caja bg-stone-200 ring-2 ring-stone-400' }}" aria-hidden="true"></span>
                                @endif
                                <span class="min-w-0">{{ $etiqueta }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Fotos de los productos</legend>
        <p class="mt-0.5 text-xs text-stone-500">Use la forma de la mayoría de sus fotos para que nada se recorte de más.</p>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach (P::OPCIONES['foto_producto'] as $valor => $etiqueta)
                <label class="group cursor-pointer">
                    <input type="radio" name="apariencia[vitrina][foto_producto]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('foto_producto') === $valor)>
                    <span class="{{ $claseOpcion }} text-xs">
                        <span class="w-4 shrink-0 rounded-sm {{ match ($valor) { 'vertical' => 'aspect-4/5 bg-stone-300', 'horizontal' => 'aspect-4/3 bg-stone-300', 'cuadrada' => 'aspect-square bg-stone-300', default => 'aspect-square border border-dashed border-stone-400' } }}" aria-hidden="true"></span>
                        {{ $etiqueta }}
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Productos por fila en computadora</legend>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach (P::OPCIONES['columnas'] as $valor => $etiqueta)
                <label class="group cursor-pointer">
                    <input type="radio" name="apariencia[vitrina][columnas]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('columnas') === (string) $valor)>
                    <span class="{{ $claseOpcion }} justify-center text-xs">{{ $etiqueta }}</span>
                </label>
            @endforeach
        </div>
        <p class="ayuda">En el teléfono siempre se ven dos.</p>
    </fieldset>

    <section class="space-y-5 border-t border-stone-200 pt-6">
        <div>
            <h3 class="text-sm font-semibold text-stone-900">Títulos e íconos</h3>
            <p class="mt-0.5 text-xs text-stone-500">El color de los títulos de las secciones claras y cómo se dibujan los íconos de la tienda.</p>
        </div>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Títulos</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['color_titulos'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][color_titulos]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('color_titulos') === $valor)>
                        <span class="{{ $claseOpcion }} text-xs">
                            <span class="font-titulos shrink-0 text-base font-semibold {{ $valor === 'tienda' ? 'text-tienda-tinta' : 'text-stone-900' }}" aria-hidden="true">Aa</span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Grosor de los íconos</legend>
            <div class="mt-2 grid grid-cols-3 gap-2">
                @foreach (P::OPCIONES['iconos'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][iconos]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('iconos') === $valor)>
                        <span class="{{ $claseOpcion }} h-full flex-col justify-center gap-1.5 text-center text-xs">
                            <span data-iconos="{{ $valor }}" class="flex gap-1 text-stone-800" aria-hidden="true">
                                <x-icono nombre="bolsa" clase="size-5" /><x-icono nombre="lupa" clase="size-5" />
                            </span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Fondo de los íconos de «Ventajas»</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['iconos_fondo'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][iconos_fondo]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('iconos_fondo') === $valor)>
                        <span class="{{ $claseOpcion }} text-xs">
                            <span data-iconos-fondo="{{ $valor }}" aria-hidden="true">
                                <span class="marco-icono grid size-8 place-items-center"><x-icono nombre="camion" clase="size-4.5" /></span>
                            </span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </section>

    <section class="space-y-5 border-t border-stone-200 pt-6">
        <div>
            <h3 class="text-sm font-semibold text-stone-900">Botones y tarjetas</h3>
            <p class="mt-0.5 text-xs text-stone-500">«Comprar», «Agregar al carrito» y los botones de la portada, y el marco de cada producto.</p>
        </div>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Botones</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['botones'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][botones]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('botones') === $valor)>
                        <span class="{{ $claseOpcion }} h-full flex-col justify-center gap-2 text-center text-xs">
                            <span data-botones="{{ $valor }}" class="[--radius-control:0.25rem]" aria-hidden="true"><span class="boton-tienda pointer-events-none inline-flex px-3 py-1.5 text-[11px] font-semibold">Comprar</span></span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Tarjeta de producto</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['tarjeta'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][tarjeta]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('tarjeta') === $valor)>
                        <span class="{{ $claseOpcion }} text-xs">
                            <span class="h-6 w-5 shrink-0 rounded {{ match ($valor) { 'borde' => 'bg-white ring-1 ring-stone-300', 'sombra' => 'bg-white shadow-md ring-1 ring-stone-900/5', 'plana' => 'bg-stone-200', default => 'border border-dashed border-stone-400' } }}" aria-hidden="true"></span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-xs font-semibold text-stone-700">Etiqueta de oferta</legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach (P::OPCIONES['etiqueta_oferta'] as $valor => $etiqueta)
                    <label class="group cursor-pointer">
                        <input type="radio" name="apariencia[vitrina][etiqueta_oferta]" value="{{ $valor }}" class="peer sr-only" @checked($opcion('etiqueta_oferta') === $valor)>
                        <span class="{{ $claseOpcion }} text-xs">
                            <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ P::desdeArreglo(['etiqueta_oferta' => $valor])->claseEtiquetaOferta() }}" aria-hidden="true">−20 %</span>
                            {{ $etiqueta }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </section>

    <label class="flex items-start gap-3 text-sm text-stone-700">
        <input type="hidden" name="apariencia[vitrina][mostrar_descripcion]" value="0">
        <input type="checkbox" name="apariencia[vitrina][mostrar_descripcion]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->mostrarDescripcion)>
        <span><span class="font-medium text-stone-900">Mostrar la descripción corta</span><span class="block text-xs text-stone-500">Debajo del nombre de cada producto, en dos líneas como máximo.</span></span>
    </label>
</div>
