@php
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $plantillaActual = old('plantilla', $apariencia->plantilla->value);
@endphp
<x-layouts.panel titulo="Apariencia" modulo="contenido">
    <x-encabezado-pagina antetitulo="Vitrina" titulo="Apariencia"
        descripcion="Cómo ven su tienda los compradores: plantilla, colores, logo e imagen de portada.">
        @if ($tiendaActiva->esPublica())
            <x-slot:acciones>
                <x-boton variante="secundario" icono="flecha-externa" :href="route('vitrina.portada', ['tienda' => $tiendaActiva->slug])" target="_blank" rel="noopener">Ver mi vitrina</x-boton>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

    <form method="POST" action="{{ route('panel.apariencia.update') }}" enctype="multipart/form-data" class="mt-8 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start" data-envio-unico data-apariencia>
        @csrf
        @method('PUT')

        <div class="space-y-6">
            {{-- Plantilla --}}
            <fieldset class="tarjeta p-6">
                <legend class="sr-only">Plantilla</legend>
                <h2 class="text-base font-semibold text-stone-900">Plantilla</h2>
                <p class="mt-1 text-sm text-stone-500">La distribución de la vitrina. Puede cambiarla cuando quiera; sus productos no se tocan.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    @foreach ($plantillas as $plantilla)
                        <label class="group relative cursor-pointer">
                            <input type="radio" name="plantilla" value="{{ $plantilla->value }}" class="peer sr-only" @checked($plantillaActual === $plantilla->value) data-plantilla-opcion>
                            <span class="block overflow-hidden rounded-xl ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                {{-- Miniatura dibujada con bloques: no hay imágenes que cargar. --}}
                                <span class="block aspect-4/3 bg-stone-50 p-2.5" aria-hidden="true">
                                    @if ($plantilla->value === 'moderna')
                                        <span class="block h-3 rounded bg-(--vista-primario,#17644e)"></span>
                                        <span class="mt-1.5 block h-8 rounded-lg bg-(--vista-primario,#17644e)/70"></span>
                                        <span class="mt-1.5 grid grid-cols-3 gap-1"><span class="h-6 rounded-md bg-white shadow-suave"></span><span class="h-6 rounded-md bg-white shadow-suave"></span><span class="h-6 rounded-md bg-white shadow-suave"></span></span>
                                    @elseif ($plantilla->value === 'minimalista')
                                        <span class="mx-auto block h-2 w-10 rounded-sm bg-stone-800"></span>
                                        <span class="mx-auto mt-1 block h-1 w-16 rounded-sm bg-stone-300"></span>
                                        <span class="mt-2 grid grid-cols-3 gap-2"><span class="h-9 bg-stone-200"></span><span class="h-9 bg-stone-200"></span><span class="h-9 bg-stone-200"></span></span>
                                    @else
                                        <span class="block h-1.5 rounded-sm bg-(--vista-primario,#17644e)"></span>
                                        <span class="mt-1 flex items-center gap-1"><span class="h-2.5 w-6 rounded-sm bg-stone-700"></span><span class="h-2.5 flex-1 rounded-full bg-white ring-1 ring-stone-200"></span></span>
                                        <span class="mt-1.5 block h-6 rounded-md bg-(--vista-primario,#17644e)/80"></span>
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

            {{-- Colores --}}
            <section class="tarjeta p-6">
                <h2 class="text-base font-semibold text-stone-900">Colores</h2>
                <p class="mt-1 text-sm text-stone-500">El color del texto encima se elige solo, para que siempre se lea bien.</p>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach (['color_primario' => ['Color principal', 'Botones, encabezado y precios.'], 'color_secundario' => ['Color de acento', 'Ofertas, contador del carrito y detalles.']] as $campo => [$etiqueta, $ayuda])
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
            </section>

            {{-- Imágenes --}}
            <section class="tarjeta p-6">
                <h2 class="text-base font-semibold text-stone-900">Logo e imagen de portada</h2>
                <p class="mt-1 text-sm text-stone-500">JPG, PNG o WebP de hasta 5 MB. El logo se ve mejor con fondo transparente (PNG); la portada, horizontal (por ejemplo 1600 × 600).</p>
                <div class="mt-5 grid gap-6 sm:grid-cols-2">
                    @foreach (['logo' => ['Logo', $apariencia->logo_public_id, 'quitar_logo'], 'banner' => ['Imagen de portada', $apariencia->banner_public_id, 'quitar_banner']] as $campo => [$etiqueta, $actual, $quitar])
                        <div>
                            <p class="etiqueta">{{ $etiqueta }}</p>
                            <div class="mt-2 grid {{ $campo === 'logo' ? 'h-28' : 'h-28' }} place-items-center overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200">
                                @if ($actual)
                                    <img src="{{ $almacen->url($actual, 600) }}" alt="{{ $etiqueta }} actual" class="size-full {{ $campo === 'logo' ? 'object-contain p-3' : 'object-cover' }}">
                                @else
                                    <span class="flex flex-col items-center gap-1 text-xs text-stone-400"><x-icono nombre="foto" clase="size-7" /> Sin {{ mb_strtolower($etiqueta) }}</span>
                                @endif
                            </div>
                            <label for="campo-{{ $campo }}" class="sr-only">{{ $actual ? 'Reemplazar' : 'Subir' }} {{ mb_strtolower($etiqueta) }}</label>
                            <input id="campo-{{ $campo }}" type="file" name="{{ $campo }}" accept="image/jpeg,image/png,image/webp"
                                class="mt-3 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                            @error($campo)<p class="error-campo">{{ $message }}</p>@enderror
                            @if ($actual)
                                <label class="mt-2 flex items-center gap-2 text-xs text-stone-600">
                                    <input type="checkbox" name="{{ $quitar }}" value="1" class="size-4 rounded accent-marca-700"> Quitar {{ mb_strtolower($etiqueta) }}
                                </label>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="tarjeta p-6">
                <label class="flex items-start gap-3 text-sm text-stone-700">
                    <input type="hidden" name="mostrar_marca_plataforma" value="0">
                    <input type="checkbox" name="mostrar_marca_plataforma" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('mostrar_marca_plataforma', $apariencia->mostrar_marca_plataforma))>
                    <span><span class="font-medium text-stone-900">Mostrar «Tienda creada con {{ config('app.name') }}»</span><span class="block text-xs text-stone-500">Un enlace discreto al pie de su vitrina.</span></span>
                </label>
            </section>
        </div>

        {{-- Vista previa: los colores se aplican con variables CSS desde contenido.js. --}}
        <aside class="lg:sticky lg:top-8">
            <div class="tarjeta overflow-hidden" data-vista-previa>
                <p class="border-b border-stone-100 px-5 py-3 text-xs font-semibold tracking-wider text-stone-400 uppercase">Vista previa</p>
                <div class="bg-stone-50 p-5">
                    <div class="overflow-hidden rounded-xl bg-white shadow-suave ring-1 ring-stone-200">
                        <div class="flex items-center justify-between bg-(--vista-primario,#17644e) px-4 py-3 text-(--vista-primario-texto,#fff)">
                            <span class="truncate text-sm font-bold">{{ $tiendaActiva->nombre }}</span>
                            <span class="relative"><x-icono nombre="bolsa" clase="size-5" /><span class="absolute -top-1 -right-1.5 grid size-4 place-items-center rounded-full bg-(--vista-secundario,#fbb324) text-[9px] font-bold text-(--vista-secundario-texto,#1c1917)">2</span></span>
                        </div>
                        <div class="p-4">
                            <div class="aspect-4/3 rounded-lg bg-stone-100"></div>
                            <p class="mt-3 text-sm font-semibold text-stone-900">Producto de ejemplo</p>
                            <p class="mt-1 text-sm font-bold text-(--vista-primario,#17644e)">Q185.00 <span class="ml-1 rounded-full bg-(--vista-secundario,#fbb324) px-2 py-0.5 text-[10px] font-semibold text-(--vista-secundario-texto,#1c1917)">Oferta</span></p>
                            <span class="mt-3 flex h-9 items-center justify-center rounded-lg bg-(--vista-primario,#17644e) text-xs font-semibold text-(--vista-primario-texto,#fff)">Agregar al carrito</span>
                        </div>
                    </div>
                </div>
                <div class="border-t border-stone-100 p-5">
                    <x-boton class="w-full" data-texto-enviando="Guardando…">Guardar apariencia</x-boton>
                </div>
            </div>
        </aside>
    </form>
</x-layouts.panel>
