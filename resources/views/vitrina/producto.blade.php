@php
    $estilo = $tema->plantilla->value;
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $variantes = $selector['variantes'];
    $conOpciones = $selector['opciones'] !== [];
    // Variante inicial: la primera disponible, o la primera si todas están agotadas.
    $inicial = collect($variantes)->firstWhere('disponible', true) ?? $variantes[0];
    $todoAgotado = collect($variantes)->every(fn ($variante) => ! $variante['disponible']);
    $imagenes = $producto->imagenes;
    // Ficha editable desde el editor (pestaña «Ficha»); sin tocarla queda como siempre.
    $ficha = $tema->personalizacion;
@endphp
<x-layouts.vitrina :titulo="$producto->meta_titulo ?: $producto->nombre" :descripcion="$producto->meta_descripcion ?: $producto->descripcion_corta"
    :canonica="route('vitrina.producto', ['producto' => $producto->slug])">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('vitrina.portada') }}" class="hover:text-stone-900">Inicio</a></li>
                @if ($producto->categoria)
                    <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                    <li><a href="{{ route('vitrina.categoria', ['categoria' => $producto->categoria->slug]) }}" class="hover:text-stone-900">{{ $producto->categoria->nombre }}</a></li>
                @endif
                <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                <li class="truncate font-medium text-stone-800" aria-current="page">{{ $producto->nombre }}</li>
            </ol>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-14">
            {{-- Galería --}}
            <div data-galeria>
                <div class="overflow-hidden rounded-caja bg-stone-100 {{ $tema->personalizacion->fotoEfectiva($tema->plantilla) === 'horizontal' ? 'aspect-4/3' : ($estilo === 'minimalista' ? 'aspect-3/4' : 'aspect-square') }}">
                    @if ($imagenes->isNotEmpty())
                        <img data-galeria-principal src="{{ $almacen->url($imagenes->first()->public_id, 1200) }}" alt="{{ $imagenes->first()->texto_alternativo ?: $producto->nombre }}"
                            class="size-full object-cover" decoding="async">
                    @else
                        <x-imagen :public-id="null" class="size-full" />
                    @endif
                </div>
                @if ($imagenes->count() > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($imagenes as $indice => $imagen)
                            <button type="button" data-galeria-miniatura data-src="{{ $almacen->url($imagen->public_id, 1200) }}" data-alt="{{ $imagen->texto_alternativo ?: $producto->nombre }}"
                                aria-label="Ver foto {{ $indice + 1 }}" aria-pressed="{{ $indice === 0 ? 'true' : 'false' }}"
                                class="aspect-square overflow-hidden rounded-xl bg-stone-100 ring-2 ring-transparent transition aria-pressed:ring-tienda">
                                <x-imagen :public-id="$imagen->public_id" :ancho="200" alt="" class="size-full" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Compra --}}
            <div class="lg:py-2">
                @if ($producto->marca)
                    <a href="{{ route('vitrina.marca', ['marca' => $producto->marca->slug]) }}"
                        class="mb-2 inline-block text-xs font-semibold tracking-[0.16em] text-tienda-tinta uppercase underline-offset-4 hover:underline">{{ $producto->marca->nombre }}</a>
                @endif
                <h1 class="{{ $estilo === 'minimalista' ? 'font-titulos text-3xl sm:text-4xl' : 'text-3xl font-bold tracking-tight sm:text-4xl' }} text-stone-900 text-balance">{{ $producto->nombre }}</h1>

                <div class="mt-4 flex flex-wrap items-baseline gap-3" aria-live="polite">
                    <x-dinero :monto="$inicial['precio']" class="text-2xl font-bold text-tienda-tinta" data-precio />
                    <x-dinero :monto="$inicial['precio_comparacion'] ?? '0.00'" class="text-base text-stone-400 line-through" data-precio-comparacion :hidden="$inicial['precio_comparacion'] === null" />
                    <span class="text-xs text-stone-500">IVA incluido</span>
                </div>

                @if ($producto->descripcion_corta)
                    <p class="mt-5 text-base leading-relaxed text-stone-600">{{ $producto->descripcion_corta }}</p>
                @endif

                @if ($producto->solo_vitrina)
                    {{-- Solo vitrina: se muestra, pero no se vende en línea ni se publica cuántas hay. --}}
                    <div class="mt-6 rounded-caja bg-acento-50 px-4 py-3 text-sm text-acento-900 ring-1 ring-acento-600/20">
                        <p class="font-semibold">Solo en vitrina: no se vende en línea.</p>
                        <p class="mt-1">Se compra en la tienda{{ $pideLicencia ? ', con su DPI y su licencia vigente de la DIGECAM' : '' }}. Abajo verá dónde conseguirlo.</p>
                    </div>
                    <div class="mt-8 space-y-6">
                @else
                <form method="POST" action="{{ route('vitrina.carrito.agregar') }}" class="mt-8 space-y-6" data-agregar-carrito data-envio-unico>
                    @csrf
                @endif
                    <div data-selector-variantes @if ($conOpciones) data-guia="1" data-guia-titulo="Elija su versión"
                        data-guia-texto="Escoja una opción de cada grupo, por ejemplo talla y color. El precio y las unidades disponibles cambian según lo que elija." @endif>
                        <script type="application/json" data-selector-datos>@json($selector)</script>

                        @if ($conOpciones)
                            {{-- Con JavaScript: botones por opción. La combinación se busca por su huella. --}}
                            <div data-selector-botones hidden class="space-y-5">
                                @foreach ($selector['opciones'] as $opcion)
                                    <fieldset>
                                        <legend class="text-sm font-semibold text-stone-900">{{ $opcion['nombre'] }}: <span data-opcion-elegida="{{ $opcion['id'] }}" class="font-normal text-stone-600"></span></legend>
                                        <div class="mt-2.5 flex flex-wrap gap-2">
                                            @foreach ($opcion['valores'] as $valor)
                                                <label class="relative">
                                                    <input type="radio" class="peer sr-only" name="opcion_{{ $opcion['id'] }}" value="{{ $valor['id'] }}"
                                                        data-valor-opcion data-opcion="{{ $opcion['id'] }}" data-etiqueta="{{ $valor['valor'] }}"
                                                        @checked(in_array($valor['id'], $inicial['valores'], true))>
                                                    <span class="inline-flex min-w-12 cursor-pointer items-center justify-center rounded-lg bg-white px-4 py-2.5 text-sm font-medium text-stone-800 ring-1 ring-stone-300 transition select-none
                                                        hover:ring-stone-500 peer-checked:bg-tienda peer-checked:text-tienda-texto peer-checked:ring-tienda peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-tienda
                                                        peer-data-agotado:text-stone-400 peer-data-agotado:line-through peer-data-agotado:peer-checked:text-tienda-texto/80">{{ $valor['valor'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>

                            {{-- Sin JavaScript: una lista con todas las combinaciones. --}}
                            <div data-selector-lista>
                                <label for="variante" class="text-sm font-semibold text-stone-900">Opción</label>
                                <select id="variante" name="variante_id" data-variante-select class="entrada-tienda mt-2">
                                    @foreach ($variantes as $variante)
                                        <option value="{{ $variante['id'] }}" @selected((int) old('variante_id', $inicial['id']) === $variante['id']) @disabled(! $variante['disponible'])>
                                            {{ $variante['descripcion'] }}{{ $variante['disponible'] ? '' : ' (agotada)' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="variante_id" value="{{ $inicial['id'] }}" data-variante-select>
                        @endif

                        @error('variante_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>

                    @if ($producto->solo_vitrina)
                        <p class="text-sm font-medium text-stone-600">Consulte existencias en la tienda.</p>
                    @else
                    <p data-estado-variante class="text-sm font-medium {{ $inicial['disponible'] ? 'text-tienda-tinta' : 'text-red-600' }}">
                        @if (! $inicial['disponible'])
                            Agotado
                        @elseif ($inicial['quedan'] === 1)
                            ¡Última unidad!
                        @elseif ($inicial['quedan'])
                            ¡Últimas {{ $inicial['quedan'] }} unidades!
                        @elseif ($inicial['disponibles'] >= App\Models\CarritoItem::CANTIDAD_MAXIMA)
                            Más de {{ App\Models\CarritoItem::CANTIDAD_MAXIMA }} disponibles
                        @else
                            {{ $inicial['disponibles'] }} disponibles
                        @endif
                    </p>
                    @endif

                    @unless ($producto->solo_vitrina)
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="cantidad" class="text-sm font-semibold text-stone-900">Cantidad</label>
                            <div class="mt-2 flex items-center rounded-lg bg-white ring-1 ring-stone-300" data-cantidad
                                data-guia="2" data-guia-texto="Indique cuántas unidades quiere. No deja pasar de las que hay disponibles.">
                                <button type="button" data-cantidad-menos class="grid size-11 place-items-center text-stone-600 hover:text-stone-900" aria-label="Quitar uno"><x-icono nombre="menos" clase="size-4" /></button>
                                <input id="cantidad" type="number" name="cantidad" value="{{ old('cantidad', 1) }}" min="1" max="{{ max(1, $inicial['disponibles']) }}" inputmode="numeric" data-cantidad-producto
                                    class="w-14 border-0 bg-transparent p-0 text-center text-sm font-semibold tabular-nums focus:ring-0 focus:outline-none">
                                <button type="button" data-cantidad-mas class="grid size-11 place-items-center text-stone-600 hover:text-stone-900" aria-label="Agregar uno"><x-icono nombre="mas" clase="size-4" /></button>
                            </div>
                        </div>
                        <button type="submit" data-boton-agregar @disabled($todoAgotado) data-guia="3" data-guia-titulo="Al carrito"
                            data-guia-texto="Agregue al carrito y siga viendo la tienda. Su carrito se guarda aunque cierre el navegador; para pagar le pediremos ingresar con su cuenta."
                            class="boton boton-tienda h-12 flex-1 px-6 text-base {{ $estilo === 'moderna' ? 'rounded-full' : ($estilo === 'minimalista' ? 'rounded-none tracking-wide uppercase' : '') }}">
                            <x-icono nombre="bolsa" clase="size-5" /> <span data-texto-agregar>{{ $todoAgotado ? 'Agotado' : 'Agregar al carrito' }}</span>
                        </button>
                    </div>
                    @error('cantidad')<p class="error-campo">{{ $message }}</p>@enderror
                    @endunless
                @if ($producto->solo_vitrina)
                    </div>
                @else
                </form>
                @endif

                {{--
                    «Avísame cuando haya»: aparece con la variante elegida agotada. Con
                    JavaScript sigue al selector de opciones (data-aviso-variante); sin
                    cuenta lleva a ingresar y vuelve a esta ficha.
                --}}
                @unless ($producto->solo_vitrina)
                    @php($yaPedido = in_array($inicial['id'], $comprador['avisos'], true))
                    <div class="mt-4 rounded-caja bg-white p-4 ring-1 ring-stone-200" data-aviso-existencia
                        data-guia="4" data-guia-texto="¿Se agotó lo que busca? Pida que le avisemos por correo apenas la tienda lo reponga."
                        data-avisos-pendientes="{{ json_encode($comprador['avisos']) }}" @if ($inicial['disponible']) hidden @endif>
                        @if ($comprador['conCuenta'])
                            <p class="flex items-start gap-2 text-sm text-stone-700" data-aviso-pendiente @unless ($yaPedido) hidden @endunless>
                                <x-icono nombre="check-circulo" clase="size-5 shrink-0 text-tienda-tinta" /> Le avisaremos por correo cuando vuelva a haber.
                            </p>
                            <form method="POST" action="{{ route('vitrina.avisos-existencia.store') }}" data-aviso-formulario data-envio-unico @if ($yaPedido) hidden @endif>
                                @csrf
                                <input type="hidden" name="variante_id" value="{{ $inicial['id'] }}" data-aviso-variante>
                                <p class="text-sm text-stone-600">Se agotó. Le escribimos apenas la tienda lo reponga.</p>
                                <button type="submit" class="boton boton-tienda-contorno mt-3">
                                    <x-icono nombre="campana" clase="size-4.5" /> Avísame cuando haya
                                </button>
                            </form>
                        @else
                            <p class="text-sm text-stone-600">Se agotó. Ingrese con su cuenta y le escribimos apenas la tienda lo reponga.</p>
                            <a href="{{ route('vitrina.cuenta.ingresar', ['volver' => 'producto', 'producto' => $producto->slug]) }}" class="boton boton-tienda-contorno mt-3">
                                <x-icono nombre="campana" clase="size-4.5" /> Avísame cuando haya
                            </a>
                        @endif
                    </div>
                    {{-- Fuera del recuadro: si la opción ya tiene existencias, el recuadro está oculto. --}}
                    @error('variante_id', 'aviso')<p class="error-campo">{{ $message }}</p>@enderror
                @endunless

                {{-- Lista de deseos: con cuenta guarda o quita; sin cuenta lleva a ingresar y vuelve a esta ficha. --}}
                <div class="mt-4" data-favorito data-guia="5" data-guia-texto="Guárdelo en favoritos para encontrarlo después en «Mi cuenta».">
                    @php($claseFavorito = 'inline-flex items-center gap-2 text-sm font-medium text-stone-600 hover:text-tienda-tinta')
                    @if ($comprador['favorito'])
                        <form method="POST" action="{{ route('vitrina.favoritos.destroy', ['favorito' => $comprador['favorito']->id]) }}" data-envio-unico>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="{{ $claseFavorito }} text-tienda-tinta">
                                <x-icono nombre="corazon" clase="size-5 fill-current" /> Quitar de favoritos
                            </button>
                        </form>
                    @elseif ($comprador['conCuenta'])
                        <form method="POST" action="{{ route('vitrina.favoritos.store') }}" data-envio-unico>
                            @csrf
                            <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                            <button type="submit" class="{{ $claseFavorito }}">
                                <x-icono nombre="corazon" clase="size-5" /> Guardar en favoritos
                            </button>
                        </form>
                    @else
                        <a href="{{ route('vitrina.cuenta.ingresar', ['volver' => 'producto', 'producto' => $producto->slug]) }}" class="{{ $claseFavorito }}">
                            <x-icono nombre="corazon" clase="size-5" /> Guardar en favoritos
                        </a>
                    @endif
                </div>
                <x-recorrido-boton texto="¿Cómo comprar?" class="mt-2 -ml-2" />

                @if ($producto->solo_vitrina)
                    <section class="mt-8 border-t border-stone-200 pt-6" aria-labelledby="titulo-donde">
                        <h2 id="titulo-donde" class="text-sm font-semibold text-stone-900">Dónde conseguirlo</h2>
                        @if ($sucursales->isEmpty())
                            <p class="mt-3 text-sm text-stone-600">Consulte a la tienda en qué local lo tiene.</p>
                        @else
                            <ul class="mt-4 space-y-5">
                                @foreach ($sucursales as $sucursal)
                                    <li class="text-sm text-stone-600">
                                        <p class="font-semibold text-stone-900">{{ $sucursal->nombre }}</p>
                                        <p>{{ $sucursal->direccion }}{{ $sucursal->municipio ? ', '.$sucursal->municipio->nombre : '' }}</p>
                                        @if ($sucursal->horario)<p class="text-xs text-stone-500">{{ $sucursal->horario }}</p>@endif
                                        @if ($sucursal->latitud !== null && $sucursal->longitud !== null)
                                            <x-mapa-ver class="mt-2 text-tienda-tinta" :latitud="$sucursal->latitud" :longitud="$sucursal->longitud" alto="h-40" />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($telefonoTienda)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telefonoTienda) }}" class="boton boton-tienda-contorno mt-5">
                                <x-icono nombre="telefono" clase="size-4.5" /> Llamar a la tienda
                            </a>
                        @endif
                    </section>
                @endif

                <ul class="mt-8 space-y-2.5 border-t border-stone-200 pt-6 text-sm text-stone-600" data-ficha-garantias>
                    @forelse ($ficha->insignias as $insignia)
                        <li class="flex items-center gap-2.5"><x-icono :nombre="$insignia['icono']" clase="size-5 shrink-0 text-tienda-tinta" /> {{ $insignia['texto'] }}</li>
                    @empty
                        @unless ($producto->solo_vitrina)
                            <li class="flex items-center gap-2.5"><x-icono nombre="camion" clase="size-5 text-tienda-tinta" /> Envíos a toda Guatemala; el costo se calcula al finalizar la compra.</li>
                        @endunless
                        <li class="flex items-center gap-2.5"><x-icono nombre="escudo" clase="size-5 text-tienda-tinta" /> Precio con IVA incluido{{ $producto->solo_vitrina ? '; se paga en la tienda.' : ' y factura electrónica.' }}</li>
                    @endforelse
                    @if ($whatsapp)
                        <li class="flex items-center gap-2.5">
                            <x-icono nombre="telefono" clase="size-5 text-tienda-tinta" />
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="font-medium text-tienda-tinta underline-offset-2 hover:underline">Preguntar por WhatsApp</a>
                        </li>
                    @endif
                </ul>

                {{-- Con pestañas, el JavaScript las arma sobre estas secciones; sin él se leen una debajo de otra. --}}
                <div @if ($ficha->fichaPestanas) data-ficha-pestanas @endif>
                @if ($producto->descripcion)
                    <section class="mt-8 border-t border-stone-200 pt-6" aria-labelledby="titulo-descripcion" data-ficha-seccion>
                        <h2 id="titulo-descripcion" class="text-sm font-semibold text-stone-900">Descripción</h2>
                        {{-- Texto escapado; los saltos de línea se respetan con whitespace-pre-line, sin HTML. --}}
                        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-stone-600">{{ $producto->descripcion }}</p>
                    </section>
                @endif

                @if ($producto->especificaciones->isNotEmpty())
                    <section class="mt-8 border-t border-stone-200 pt-6" aria-labelledby="titulo-especificaciones" data-ficha-seccion>
                        <h2 id="titulo-especificaciones" class="text-sm font-semibold text-stone-900">Especificaciones</h2>
                        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                            @foreach ($producto->especificaciones->sortBy(fn ($e) => [$e->campo->orden, $e->campo->id]) as $especificacion)
                                <dt class="text-stone-500">{{ $especificacion->campo->nombre }}</dt>
                                <dd class="text-stone-800">{{ $especificacion->campo->mostrar($especificacion->valor) }}</dd>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($producto->marca || $producto->categoria || $conOpciones)
                    <section class="mt-8 border-t border-stone-200 pt-6" aria-labelledby="titulo-detalles" data-ficha-seccion>
                        <h2 id="titulo-detalles" class="text-sm font-semibold text-stone-900">Detalles</h2>
                        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                            @if ($producto->marca)
                                <dt class="text-stone-500">Marca</dt>
                                <dd><a href="{{ route('vitrina.marca', ['marca' => $producto->marca->slug]) }}" class="text-stone-800 underline-offset-2 hover:underline">{{ $producto->marca->nombre }}</a></dd>
                            @endif
                            @if ($producto->categoria)
                                <dt class="text-stone-500">Categoría</dt>
                                <dd><a href="{{ route('vitrina.categoria', ['categoria' => $producto->categoria->slug]) }}" class="text-stone-800 underline-offset-2 hover:underline">{{ $producto->categoria->nombre }}</a></dd>
                            @endif
                            @foreach ($selector['opciones'] as $opcion)
                                <dt class="text-stone-500">{{ $opcion['nombre'] }}</dt>
                                <dd class="text-stone-800">{{ collect($opcion['valores'])->pluck('valor')->implode(', ') }}</dd>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($ficha->fichaEnvios)
                    <section class="mt-8 border-t border-stone-200 pt-6" aria-labelledby="titulo-envios" data-ficha-seccion>
                        <h2 id="titulo-envios" class="text-sm font-semibold text-stone-900">Envíos y devoluciones</h2>
                        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-stone-600">{{ $ficha->fichaEnvios }}</p>
                    </section>
                @endif
                </div>
            </div>
        </div>

        @if ($resenas['total'] > 0)
            <section class="mt-16 max-w-3xl" aria-labelledby="titulo-resenas">
                <div class="flex flex-wrap items-baseline gap-3">
                    <h2 id="titulo-resenas" class="{{ $estilo === 'minimalista' ? 'font-titulos text-2xl' : 'text-xl font-bold tracking-tight' }} text-stone-900">Opiniones de compradores</h2>
                    <p class="text-sm text-stone-600"><span class="font-semibold text-stone-900">{{ $resenas['promedio'] }}</span> de 5 · {{ $resenas['total'] }} {{ $resenas['total'] === 1 ? 'opinión' : 'opiniones' }} de compras verificadas</p>
                </div>
                <ul class="mt-6 divide-y divide-stone-200">
                    @foreach ($resenas['resenas'] as $resena)
                        <li class="py-5">
                            <p class="text-sm font-semibold text-stone-900">
                                <span class="text-tienda-tinta" aria-label="{{ $resena['calificacion'] }} de 5">{{ str_repeat('★', $resena['calificacion']) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $resena['calificacion']) }}</span></span>
                                · {{ $resena['autor'] }}
                            </p>
                            <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-stone-700">{{ $resena['comentario'] }}</p>
                            @if ($resena['respuesta'])
                                <p class="mt-3 rounded-lg bg-stone-50 px-4 py-3 text-sm text-stone-600 ring-1 ring-stone-200"><span class="font-semibold text-stone-900">Respuesta de la tienda:</span> {{ $resena['respuesta'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($ficha->fichaRelacionados && $relacionados->isNotEmpty())
            <section class="mt-20" aria-labelledby="titulo-relacionados">
                <h2 id="titulo-relacionados" class="{{ $estilo === 'minimalista' ? 'text-center font-titulos text-2xl' : 'text-xl font-bold tracking-tight' }} text-stone-900">{{ $ficha->relacionadosTitulo ?? 'También le puede interesar' }}</h2>
                <x-vitrina.rejilla :productos="$relacionados" :estilo="$estilo" class="mt-6" />
            </section>
        @endif
    </div>
</x-layouts.vitrina>
