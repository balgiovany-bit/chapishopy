@php
    // Lo guardado se separa en el destino de la lista o «otro» con su enlace.
    $separar = fn (?array $elemento) => $elemento === null
        ? ['texto' => '', 'destino' => '', 'url' => '']
        : (str_starts_with($elemento['enlace'], 'https://')
            ? ['texto' => $elemento['texto'], 'destino' => 'otro', 'url' => $elemento['enlace']]
            : ['texto' => $elemento['texto'], 'destino' => $elemento['enlace'], 'url' => '']);
    $filas = collect(range(0, $maximo - 1))->map(fn (int $i) => $separar($menu->elementos[$i] ?? null));
    $boton = $separar($menu->boton);
    $modo = old('modo', $menu->propio ? 'propio' : 'automatico');
@endphp
<x-layouts.panel titulo="Menú de la tienda" modulo="contenido">
    <x-encabezado-pagina antetitulo="Vitrina" titulo="Menú de la tienda"
        descripcion="Los enlaces de arriba de su tienda, un botón destacado y su estilo. Los cambios se ven al guardar.">
        <x-slot:acciones>
            <x-boton variante="secundario" icono="flecha-externa" :href="$urlVitrina" target="_blank" rel="noopener">Ver mi tienda</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <x-ayuda-pantalla class="max-w-3xl" :pasos="[
        'Si le basta con sus categorías, deje «Sus categorías» y no haga nada más.',
        'Para elegir sus enlaces, marque «Los que usted elija», escriba el texto de cada uno y a dónde lleva.',
        'Use las flechas para cambiar el orden; los renglones vacíos no se muestran.',
        'Opcional: un botón destacado junto al carrito, por ejemplo «Ofertas».',
        'Elija el estilo y pulse «Guardar menú».',
    ]" />

    <form method="POST" action="{{ route('panel.menu.update') }}" class="mt-8 max-w-3xl space-y-6" data-envio-unico data-siempre-activo data-menu-vitrina>
        @csrf
        @method('PUT')

        <fieldset class="tarjeta p-6">
            <legend class="sr-only">Qué enlaces mostrar</legend>
            <h2 class="text-sm font-semibold text-stone-900">¿Qué enlaces muestra el menú?</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach (['automatico' => ['Sus categorías', 'Se arma solo con las categorías que tenga. No hay que hacer nada.'], 'propio' => ['Los que usted elija', 'Hasta '.$maximo.' enlaces: categorías, páginas, ofertas, WhatsApp u otro sitio.']] as $valor => [$titulo, $ayuda])
                    <label class="group relative cursor-pointer">
                        <input type="radio" name="modo" value="{{ $valor }}" class="peer sr-only" @checked($modo === $valor) data-modo-menu>
                        <span class="block h-full rounded-xl bg-white p-4 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                            <span class="block text-sm font-semibold text-stone-900">{{ $titulo }}</span>
                            <span class="mt-1 block text-xs text-stone-500">{{ $ayuda }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('modo')<p class="error-campo">{{ $message }}</p>@enderror
        </fieldset>

        <section class="tarjeta overflow-hidden" data-menu-propio>
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Sus enlaces, en orden</h2>
                <p class="mt-1 text-xs text-stone-500">Escriba el texto y elija a dónde lleva. Los renglones vacíos no se muestran. Use las flechas para cambiar el orden.</p>
            </div>
            <ol class="divide-y divide-stone-100" data-filas-menu>
                @foreach ($filas as $i => $fila)
                    @php
                        $texto = old("elementos.$i.texto", $fila['texto']);
                        $destino = old("elementos.$i.destino", $fila['destino']);
                        $url = old("elementos.$i.url", $fila['url']);
                    @endphp
                    <li class="grid gap-3 px-6 py-4 sm:grid-cols-[2rem_1fr_1fr_auto] sm:items-start" data-fila-menu>
                        <span class="hidden pt-2.5 text-sm font-semibold text-stone-400 tabular-nums sm:block" data-numero-fila>{{ $i + 1 }}</span>
                        <div>
                            <label class="sr-only" for="texto-{{ $i }}">Texto del enlace {{ $i + 1 }}</label>
                            <input id="texto-{{ $i }}" name="elementos[{{ $i }}][texto]" value="{{ $texto }}" maxlength="30" class="entrada" placeholder="Texto, p. ej. Ofertas" data-campo-fila="texto">
                            @error("elementos.$i.texto")<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="sr-only" for="destino-{{ $i }}">A dónde lleva el enlace {{ $i + 1 }}</label>
                            <select id="destino-{{ $i }}" name="elementos[{{ $i }}][destino]" class="entrada" data-destino data-campo-fila="destino">
                                <option value="">— Lleva a… —</option>
                                @foreach ($destinos as $grupo => $opciones)
                                    @if ($opciones !== [])
                                        <optgroup label="{{ $grupo }}">
                                            @foreach ($opciones as $valor => $nombre)
                                                <option value="{{ $valor }}" @selected($destino === $valor)>{{ $nombre }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                            <input name="elementos[{{ $i }}][url]" value="{{ $url }}" maxlength="255" inputmode="url" class="entrada" placeholder="https://…" data-url-otro data-campo-fila="url" aria-label="Enlace del otro sitio">
                            @error("elementos.$i.destino")<p class="error-campo">{{ $message }}</p>@enderror
                            @error("elementos.$i.url")<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex gap-1 sm:pt-1">
                            <button type="button" class="rounded-md p-1.5 text-stone-500 hover:bg-stone-100 disabled:opacity-30" data-subir aria-label="Subir"><x-icono nombre="chevron-abajo" clase="size-4 rotate-180" /></button>
                            <button type="button" class="rounded-md p-1.5 text-stone-500 hover:bg-stone-100 disabled:opacity-30" data-bajar aria-label="Bajar"><x-icono nombre="chevron-abajo" clase="size-4" /></button>
                            <button type="button" class="rounded-md p-1.5 text-stone-500 hover:bg-red-50 hover:text-red-600" data-vaciar aria-label="Vaciar este renglón"><x-icono nombre="cerrar" clase="size-4" /></button>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <fieldset class="tarjeta space-y-4 p-6">
            <legend class="sr-only">Botón destacado</legend>
            <div>
                <h2 class="text-sm font-semibold text-stone-900">Botón destacado <span class="font-normal text-stone-400">(opcional)</span></h2>
                <p class="mt-1 text-xs text-stone-500">Aparece junto al carrito, con el color de su tienda. Por ejemplo «Ofertas» o «Escríbanos».</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 sm:items-start">
                <x-campo nombre="boton_texto" etiqueta="Texto" maxlength="24" :valor="$boton['texto']" placeholder="Ofertas" />
                <div class="space-y-2">
                    <label for="boton-destino" class="etiqueta">Lleva a</label>
                    <select id="boton-destino" name="boton_destino" class="entrada" data-destino>
                        <option value="">— Sin botón —</option>
                        @foreach ($destinos as $grupo => $opciones)
                            @if ($opciones !== [])
                                <optgroup label="{{ $grupo }}">
                                    @foreach ($opciones as $valor => $nombre)
                                        <option value="{{ $valor }}" @selected(old('boton_destino', $boton['destino']) === $valor)>{{ $nombre }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <input name="boton_url" value="{{ old('boton_url', $boton['url']) }}" maxlength="255" inputmode="url" class="entrada" placeholder="https://…" data-url-otro aria-label="Enlace del otro sitio">
                    @error('boton_destino')<p class="error-campo">{{ $message }}</p>@enderror
                    @error('boton_url')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="tarjeta p-6">
            <legend class="sr-only">Estilo del menú</legend>
            <h2 class="text-sm font-semibold text-stone-900">Estilo del menú</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($estilos as $valor => $nombre)
                    <label class="group relative cursor-pointer">
                        <input type="radio" name="estilo" value="{{ $valor }}" class="peer sr-only" @checked(old('estilo', $menu->estilo) === $valor)>
                        <span class="flex h-full items-center justify-between gap-3 rounded-xl bg-white p-4 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                            <span class="text-sm font-semibold text-stone-900">{{ $nombre }}</span>
                            <span @class([
                                'text-sm text-stone-700',
                                'rounded-full px-3 py-1 ring-1 ring-stone-300' => $valor === 'pildora',
                                'underline decoration-2 underline-offset-4' => $valor === 'subrayado',
                                'text-[11px] font-semibold tracking-[0.2em] uppercase' => $valor === 'mayusculas',
                            ])>Ofertas</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('estilo')<p class="error-campo">{{ $message }}</p>@enderror
        </fieldset>

        <div class="flex justify-end">
            <x-boton icono="check" data-texto-enviando="Guardando…">Guardar menú</x-boton>
        </div>
    </form>
</x-layouts.panel>
