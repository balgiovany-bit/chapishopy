@php
    $soporte = $impersonacion ?? null;
    // Íconos que el editor clona desde aquí: el JavaScript no arma SVG a mano.
    $iconos = array_unique(array_merge(
        array_column(App\Servicios\Vitrina\Bloques\EsquemaBloques::tipos(), 'icono'),
        array_keys(App\Servicios\Vitrina\Bloques\EsquemaBloques::ICONOS),
        ['ojo', 'ojo-tachado', 'copiar', 'basura', 'arriba', 'abajo', 'mas', 'chevron-izquierda', 'chevron-derecha', 'arrastrar', 'candado', 'foto', 'cerrar', 'check', 'alerta'],
    ));
    // Solo la página de inicio trae las pestañas de la tienda: el estilo y el menú son de toda la tienda.
    $ajustesTienda ??= null;
    $pestanaInicial = $ajustesTienda ? ($pestanaInicial ?? 'secciones') : 'secciones';
    $pestanas = [
        'secciones' => ['Secciones', 'capas'],
        'estilo' => ['Estilo', 'paleta'],
        'logo' => ['Logo', 'foto'],
        'menu' => ['Menú', 'menu'],
        'pie' => ['Pie y redes', 'mundo'],
        'ficha' => ['Ficha', 'etiqueta'],
    ];
    // Opción elegible de las pestañas (radio dentro de un label con la clase «group»).
    $claseOpcion = 'flex items-center gap-2.5 rounded-lg bg-white px-3 py-2 text-sm text-stone-800 ring-1 ring-stone-200 transition peer-checked:bg-marca-50/60 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300';
@endphp
<x-layouts.base titulo="Editor de la tienda" modulo="editor" class="h-full overflow-hidden bg-stone-100 text-stone-900" :fuentes="['instrument-sans', 'lora', 'nunito', 'playfair-display', 'oswald', 'montserrat']">
    <div class="flex h-full flex-col">
        @if ($soporte)
            <x-barra-impersonacion :soporte="$soporte" />
        @endif

        {{-- Barra superior --}}
        <header class="flex h-14 shrink-0 items-center gap-3 border-b border-stone-200 bg-white px-3 sm:px-4">
            <a href="{{ $volver ?? route('panel.inicio') }}" data-volver class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-stone-900">
                <x-icono nombre="chevron-izquierda" clase="size-4" />
                <span class="hidden sm:inline">{{ isset($volver) ? 'Páginas' : 'Panel' }}</span>
            </a>
            <div class="min-w-0 border-l border-stone-200 pl-3">
                <p class="truncate text-sm font-semibold">{{ $tienda->nombre }}</p>
                <p class="truncate text-xs text-stone-500">{{ $subtitulo }}</p>
            </div>

            <div class="mx-auto hidden items-center gap-1 rounded-lg bg-stone-100 p-1 md:flex" role="group" aria-label="Tamaño de la vista previa">
                <button type="button" data-dispositivo="escritorio" aria-pressed="true" class="grid size-8 place-items-center rounded-md text-stone-500 aria-pressed:bg-white aria-pressed:text-stone-900 aria-pressed:shadow-suave" title="Computadora">
                    <x-icono nombre="escritorio" clase="size-4.5" /><span class="sr-only">Computadora</span>
                </button>
                <button type="button" data-dispositivo="movil" aria-pressed="false" class="grid size-8 place-items-center rounded-md text-stone-500 aria-pressed:bg-white aria-pressed:text-stone-900 aria-pressed:shadow-suave" title="Teléfono">
                    <x-icono nombre="movil" clase="size-4.5" /><span class="sr-only">Teléfono</span>
                </button>
            </div>

            <div class="ml-auto flex items-center gap-2 md:ml-0">
                <span data-estado class="hidden text-xs font-medium text-stone-500 lg:inline" role="status" aria-live="polite">Sin cambios</span>
                <button type="button" data-deshacer disabled class="boton boton-secundario boton-chico disabled:opacity-40" title="Deshacer (Ctrl+Z)">Deshacer</button>
                <button type="button" data-rehacer disabled class="boton boton-secundario boton-chico disabled:opacity-40" title="Rehacer (Ctrl+Y)">Rehacer</button>
                <a href="{{ $urlVitrina }}" target="_blank" rel="noopener" class="boton boton-secundario boton-chico hidden lg:inline-flex">
                    Ver tienda <x-icono nombre="flecha-externa" clase="size-3.5" />
                </a>
                <button type="button" data-publicar disabled class="boton boton-primario boton-chico disabled:opacity-50">
                    <span class="hidden sm:inline">Guardar y aplicar cambios</span><span class="sm:hidden">Guardar</span>
                </button>
            </div>
        </header>

        <div class="flex min-h-0 flex-1">
            {{-- Panel lateral: lista de secciones o ajustes de la elegida --}}
            <aside class="flex w-full shrink-0 flex-col border-r border-stone-200 bg-white md:w-[360px]" data-panel-lateral data-pestana-inicial="{{ $pestanaInicial }}">
                @if ($ajustesTienda)
                    <div role="tablist" aria-label="Partes del editor" class="grid shrink-0 grid-cols-6 border-b border-stone-200 bg-stone-50/70" data-pestanas>
                        @foreach ($pestanas as $clave => [$etiqueta, $icono])
                            <button type="button" role="tab" id="pestana-{{ $clave }}" aria-controls="panel-{{ $clave }}" data-pestana="{{ $clave }}"
                                aria-selected="{{ $clave === $pestanaInicial ? 'true' : 'false' }}" tabindex="{{ $clave === $pestanaInicial ? '0' : '-1' }}"
                                class="relative flex flex-col items-center gap-1 px-1 pt-2.5 pb-2 text-[11px] leading-tight font-semibold text-stone-500 transition hover:bg-white hover:text-stone-800 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-marca-500 aria-selected:bg-white aria-selected:text-marca-800 aria-selected:after:absolute aria-selected:after:inset-x-2 aria-selected:after:bottom-0 aria-selected:after:h-0.5 aria-selected:after:rounded-full aria-selected:after:bg-marca-600">
                                <x-icono :nombre="$icono" clase="size-5" />
                                <span class="text-center">{{ $etiqueta }}</span>
                                <span data-marca-cambio hidden class="absolute top-1.5 right-2 size-1.5 rounded-full bg-acento-500" title="Con cambios sin guardar"></span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <div role="{{ $ajustesTienda ? 'tabpanel' : 'presentation' }}" id="panel-secciones" aria-labelledby="pestana-secciones" data-panel-pestana="secciones"
                    class="flex min-h-0 flex-1 flex-col" @if ($pestanaInicial !== 'secciones') hidden @endif>
                <div data-vista-lista class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-center justify-between gap-2 border-b border-stone-100 px-4 py-3">
                        <h1 class="text-sm font-semibold">Secciones</h1>
                        <button type="button" data-abrir-disenos class="text-xs font-semibold text-marca-700 hover:underline">Diseños listos</button>
                    </div>
                    {{-- En una página secundaria, el logo y el estilo se ajustan en el editor de la página de inicio. --}}
                    @unless ($ajustesTienda)
                        <a href="{{ route('panel.editor.edit', ['pestana' => 'estilo']) }}"
                            class="mx-3 mt-3 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm ring-1 ring-stone-200 transition hover:bg-stone-50 hover:ring-marca-300">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-stone-100 text-stone-600"><x-icono nombre="paleta" clase="size-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-stone-900">Estilo, logo y menú</span>
                                <span class="block text-xs text-stone-500">Son de toda la tienda: se cambian en el editor de la tienda</span>
                            </span>
                            <x-icono nombre="chevron-derecha" clase="size-4 text-stone-400" />
                        </a>
                    @endunless
                    <div data-aviso-plan class="mx-4 mt-3 hidden rounded-lg bg-acento-50 px-3 py-2 text-xs text-stone-700 ring-1 ring-acento-200"></div>
                    <ol data-lista-secciones class="min-h-0 flex-1 space-y-1 overflow-y-auto p-3" aria-label="Secciones de la página"></ol>
                    <div class="border-t border-stone-100 p-3">
                        <button type="button" data-abrir-agregar class="flex w-full items-center justify-center gap-2 rounded-xl border-2 border-dashed border-stone-300 px-4 py-3 text-sm font-semibold text-stone-700 transition hover:border-marca-400 hover:bg-marca-50/50 hover:text-marca-800">
                            <x-icono nombre="mas" clase="size-5" /> Agregar sección
                        </button>
                    </div>
                </div>

                <div data-vista-ajustes hidden class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-center gap-2 border-b border-stone-100 px-2 py-2.5">
                        <button type="button" data-volver-lista class="grid size-8 place-items-center rounded-lg text-stone-500 hover:bg-stone-100 hover:text-stone-900" aria-label="Volver a las secciones">
                            <x-icono nombre="chevron-izquierda" clase="size-5" />
                        </button>
                        <h2 data-titulo-ajustes class="min-w-0 flex-1 truncate text-sm font-semibold"></h2>
                    </div>
                    <div data-campos class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4"></div>
                    <div class="flex items-center justify-between gap-2 border-t border-stone-100 px-4 py-3">
                        <button type="button" data-duplicar-actual class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 hover:text-stone-900"><x-icono nombre="copiar" clase="size-4" /> Duplicar</button>
                        <button type="button" data-eliminar-actual class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 hover:text-red-700"><x-icono nombre="basura" clase="size-4" /> Eliminar sección</button>
                    </div>
                </div>
                </div>

                @if ($ajustesTienda)
                    {{-- Estilo, logo, menú, pie y ficha: un borrador más, que se guarda con las secciones. Sin action: lo envía el editor. --}}
                    <form class="contents" data-ajustes-tienda novalidate>
                        @foreach (['estilo', 'logo', 'menu', 'pie', 'ficha'] as $clave)
                            <div role="tabpanel" id="panel-{{ $clave }}" aria-labelledby="pestana-{{ $clave }}" data-panel-pestana="{{ $clave }}"
                                class="min-h-0 flex-1 overflow-y-auto" @if ($pestanaInicial !== $clave) hidden @endif>
                                @include('panel.editor.pestanas.'.$clave)
                            </div>
                        @endforeach
                    </form>
                @endif
            </aside>

            {{-- Vista previa: la vitrina real con el borrador, sin guardar --}}
            <main class="relative hidden min-w-0 flex-1 items-start justify-center overflow-clip p-4 md:flex lg:p-6" data-area-vista-previa>
                <div data-marco class="relative h-full w-full overflow-clip rounded-xl bg-white shadow-elevada ring-1 ring-stone-900/10 transition-all duration-300">
                    <iframe name="vista-previa-editor" title="Vista previa: {{ $subtitulo }}" class="size-full" data-vista-previa></iframe>
                    <div data-cargando class="pointer-events-none absolute top-3 right-3 hidden items-center gap-2 rounded-full bg-stone-900/85 px-3 py-1.5 text-xs font-medium text-white backdrop-blur">
                        <span class="size-2 animate-pulse rounded-full bg-marca-400"></span> Actualizando
                    </div>
                </div>
            </main>
        </div>
    </div>

    {{-- Formulario de la vista previa: se envía al iframe con el borrador --}}
    <form method="POST" action="{{ $datosEditor['urls']['vistaPrevia'] }}" target="vista-previa-editor" data-formulario-vista-previa hidden>
        @csrf
        <input type="hidden" name="bloques" value="">
    </form>

    {{-- Agregar sección --}}
    <dialog data-dialogo-agregar aria-labelledby="titulo-agregar" class="m-auto w-[min(56rem,calc(100%-1.5rem))] max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-900/60">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-stone-100 bg-white px-5 py-4">
            <h2 id="titulo-agregar" class="text-base font-semibold">Agregar sección</h2>
            <button type="button" data-cerrar-dialogo class="grid size-8 place-items-center rounded-lg text-stone-500 hover:bg-stone-100" aria-label="Cerrar"><x-icono nombre="cerrar" clase="size-5" /></button>
        </div>
        <ul data-tipos class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3"></ul>
    </dialog>

    {{-- Diseños listos --}}
    <dialog data-dialogo-disenos aria-labelledby="titulo-disenos" class="m-auto w-[min(48rem,calc(100%-1.5rem))] max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-900/60">
        <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
            <div>
                <h2 id="titulo-disenos" class="text-base font-semibold">Diseños listos</h2>
                <p class="mt-0.5 text-xs text-stone-500">Reemplaza las secciones del borrador. Nada cambia en su tienda hasta que pulse «Guardar y aplicar cambios».</p>
            </div>
            <button type="button" data-cerrar-dialogo class="grid size-8 place-items-center rounded-lg text-stone-500 hover:bg-stone-100" aria-label="Cerrar"><x-icono nombre="cerrar" clase="size-5" /></button>
        </div>
        <ul data-disenos class="grid gap-3 p-5 sm:grid-cols-3"></ul>
    </dialog>

    {{-- Aviso flotante --}}
    <div data-aviso hidden role="status" aria-live="polite" class="fixed bottom-5 left-1/2 z-50 -translate-x-1/2 rounded-full bg-stone-900 px-5 py-3 text-sm font-medium text-white shadow-elevada"></div>

    <template data-plantilla-iconos>
        @foreach ($iconos as $icono)
            <x-icono :nombre="$icono" data-icono="{{ $icono }}" clase="size-5" />
        @endforeach
    </template>
    <script type="application/json" data-datos-editor>@json($datosEditor)</script>
    @if ($ajustesTienda)
        <x-editor-logo />
    @endif
</x-layouts.base>
