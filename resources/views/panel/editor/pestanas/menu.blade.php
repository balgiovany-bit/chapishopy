{{-- Pestaña Menú del editor: lo que antes era la pantalla «Menú de la tienda». --}}
@php
    $menu = $ajustesTienda['menu'];
    $maximo = $ajustesTienda['maximoMenu'];
    $destinos = $ajustesTienda['destinos'];
    // Lo guardado se separa en el destino de la lista o «otro» con su enlace.
    $separar = fn (?array $elemento) => $elemento === null
        ? ['texto' => '', 'destino' => '', 'url' => '']
        : (str_starts_with($elemento['enlace'], 'https://')
            ? ['texto' => $elemento['texto'], 'destino' => 'otro', 'url' => $elemento['enlace']]
            : ['texto' => $elemento['texto'], 'destino' => $elemento['enlace'], 'url' => '']);
    $filas = collect(range(0, $maximo - 1))->map(fn (int $i) => $separar($menu->elementos[$i] ?? null));
    $boton = $separar($menu->boton);
    $modo = $menu->propio ? 'propio' : 'automatico';
@endphp
<div class="space-y-7 p-4" data-menu-editor>
    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">¿Qué enlaces muestra el menú?</legend>
        <div class="mt-3 space-y-2">
            @foreach (['automatico' => ['Sus categorías', 'Se arma solo con sus categorías. No hay que hacer nada.'], 'propio' => ['Los que usted elija', 'Hasta '.$maximo.' enlaces: categorías, páginas, ofertas, WhatsApp u otro sitio.']] as $valor => [$titulo, $ayuda])
                <label class="group block cursor-pointer">
                    <input type="radio" name="menu[modo]" value="{{ $valor }}" class="peer sr-only" @checked($modo === $valor) data-modo-menu>
                    <span class="{{ $claseOpcion }} items-start">
                        <span>
                            <span class="block font-semibold text-stone-900">{{ $titulo }}</span>
                            <span class="block text-xs text-stone-500">{{ $ayuda }}</span>
                        </span>
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <section data-menu-propio>
        <h3 class="text-sm font-semibold text-stone-900">Sus enlaces, en orden</h3>
        <p class="mt-0.5 text-xs text-stone-500">Los renglones vacíos no se muestran. Use las flechas para cambiar el orden.</p>
        <ol class="mt-3 space-y-2" data-filas-menu>
            @foreach ($filas as $i => $fila)
                <li class="rounded-xl bg-stone-50 p-2.5 ring-1 ring-stone-200" data-fila-menu>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-stone-400 tabular-nums">{{ $i + 1 }}</span>
                        <label class="sr-only" for="menu-texto-{{ $i }}">Texto del enlace {{ $i + 1 }}</label>
                        <input id="menu-texto-{{ $i }}" name="menu[elementos][{{ $i }}][texto]" value="{{ $fila['texto'] }}" maxlength="30" class="entrada mt-0 min-w-0 flex-1 py-1.5 text-sm" placeholder="Texto, p. ej. Ofertas" data-campo-fila="texto">
                        <button type="button" class="rounded-md p-1 text-stone-500 hover:bg-white disabled:opacity-30" data-subir aria-label="Subir el enlace {{ $i + 1 }}"><x-icono nombre="arriba" clase="size-4" /></button>
                        <button type="button" class="rounded-md p-1 text-stone-500 hover:bg-white disabled:opacity-30" data-bajar aria-label="Bajar el enlace {{ $i + 1 }}"><x-icono nombre="abajo" clase="size-4" /></button>
                        <button type="button" class="rounded-md p-1 text-stone-500 hover:bg-red-50 hover:text-red-600" data-vaciar aria-label="Vaciar el enlace {{ $i + 1 }}"><x-icono nombre="cerrar" clase="size-4" /></button>
                    </div>
                    <div class="mt-2 space-y-2 pl-5.5">
                        <label class="sr-only" for="menu-destino-{{ $i }}">A dónde lleva el enlace {{ $i + 1 }}</label>
                        <select id="menu-destino-{{ $i }}" name="menu[elementos][{{ $i }}][destino]" class="entrada mt-0 py-1.5 text-sm" data-destino data-campo-fila="destino">
                            <option value="">— Lleva a… —</option>
                            @include('panel.editor.pestanas.opciones-destino', ['elegido' => $fila['destino']])
                        </select>
                        <input name="menu[elementos][{{ $i }}][url]" value="{{ $fila['url'] }}" maxlength="255" inputmode="url" class="entrada mt-0 py-1.5 text-sm" placeholder="https://…" data-url-otro data-campo-fila="url" aria-label="Enlace del otro sitio, renglón {{ $i + 1 }}">
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <fieldset class="space-y-3">
        <legend class="text-sm font-semibold text-stone-900">Botón destacado <span class="font-normal text-stone-400">(opcional)</span></legend>
        <p class="text-xs text-stone-500">Junto al carrito, con el color de su tienda. Por ejemplo «Ofertas» o «Escríbanos».</p>
        <x-campo nombre="menu[boton_texto]" id="editor-boton-texto" etiqueta="Texto" maxlength="24" :valor="$boton['texto']" placeholder="Ofertas" />
        <div class="space-y-2">
            <label for="editor-boton-destino" class="etiqueta">Lleva a</label>
            <select id="editor-boton-destino" name="menu[boton_destino]" class="entrada" data-destino>
                <option value="">— Sin botón —</option>
                @include('panel.editor.pestanas.opciones-destino', ['elegido' => $boton['destino']])
            </select>
            <input name="menu[boton_url]" value="{{ $boton['url'] }}" maxlength="255" inputmode="url" class="entrada mt-0" placeholder="https://…" data-url-otro aria-label="Enlace del otro sitio para el botón">
        </div>
    </fieldset>

    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Estilo del menú</legend>
        <div class="mt-3 space-y-2">
            @foreach ($ajustesTienda['estilosMenu'] as $valor => $nombre)
                <label class="group block cursor-pointer">
                    <input type="radio" name="menu[estilo]" value="{{ $valor }}" class="peer sr-only" @checked($menu->estilo === $valor)>
                    <span class="{{ $claseOpcion }} justify-between">
                        <span class="font-medium text-stone-900">{{ $nombre }}</span>
                        <span @class([
                            'text-xs text-stone-700',
                            'rounded-full px-2.5 py-0.5 ring-1 ring-stone-300' => $valor === 'pildora',
                            'underline decoration-2 underline-offset-4' => $valor === 'subrayado',
                            'text-[10px] font-semibold tracking-[0.2em] uppercase' => $valor === 'mayusculas',
                        ])>Ofertas</span>
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>
</div>
