<x-layouts.panel titulo="Mi tienda">
    <x-encabezado-pagina antetitulo="Administración" titulo="Mi tienda"
        descripcion="Datos generales, fiscales y de ubicación. El NIT y el régimen deciden qué documento fiscal emite la tienda." />

    <form method="POST" action="{{ route('panel.tienda.update') }}" class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr]" data-envio-unico>
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <section class="tarjeta">
                <div class="border-b border-stone-100 px-6 py-4"><h2 class="text-sm font-semibold text-stone-900">Datos generales</h2></div>
                <div class="space-y-5 p-6">
                    <x-campo nombre="nombre" etiqueta="Nombre de la tienda" :valor="$tienda->nombre" requerido maxlength="120" />
                    <div class="grid gap-5 sm:grid-cols-[1fr_14rem]">
                        <div>
                            <label for="campo-descripcion" class="etiqueta">¿De qué se trata su tienda? <span class="font-normal text-stone-400">(opcional)</span></label>
                            <textarea id="campo-descripcion" name="descripcion" rows="2" maxlength="300" class="entrada {{ $errors->has('descripcion') ? 'entrada-error' : '' }}"
                                placeholder="Café de altura tostado cada semana en Antigua Guatemala.">{{ old('descripcion', $tienda->descripcion) }}</textarea>
                            @error('descripcion')<p class="error-campo">{{ $message }}</p>@else<p class="ayuda">Una o dos frases. Se muestra en el directorio de {{ config('app.name') }} y en los buscadores.</p>@enderror
                        </div>
                        <div>
                            <label for="campo-rubro" class="etiqueta">Rubro</label>
                            <select id="campo-rubro" name="rubro" class="entrada">
                                <option value="">Sin elegir</option>
                                @foreach (App\Enums\RubroTienda::cases() as $rubro)
                                    <option value="{{ $rubro->value }}" @selected(old('rubro', $tienda->rubro?->value) === $rubro->value)>{{ $rubro->etiqueta() }}</option>
                                @endforeach
                            </select>
                            @error('rubro')<p class="error-campo">{{ $message }}</p>@else<p class="ayuda">Para encontrarla en el directorio.</p>@enderror
                        </div>
                    </div>
                    <div>
                        <p class="etiqueta">Dirección web de su tienda</p>
                        <p class="mt-1.5 rounded-lg bg-stone-50 px-3.5 py-2.5 font-mono text-sm break-all text-stone-800 ring-1 ring-stone-200">{{ route('vitrina.portada', ['tienda' => $tienda->slug]) }}</p>
                        <p class="ayuda">Compártala en sus redes y en WhatsApp. {{ $tienda->esPublica() ? 'Ya está publicada.' : 'Se verá cuando publique la tienda.' }}</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-campo nombre="email" etiqueta="Correo de contacto" tipo="email" :valor="$tienda->email" />
                        <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$tienda->telefono" placeholder="2222 3333" />
                    </div>
                </div>
            </section>

            <section class="tarjeta">
                <div class="border-b border-stone-100 px-6 py-4"><h2 class="text-sm font-semibold text-stone-900">Datos fiscales</h2></div>
                <div class="space-y-5 p-6">
                    <x-campo nombre="nit" etiqueta="NIT" :valor="$tienda->nit" maxlength="15" autocomplete="off"
                        ayuda="El NIT del dueño o de la empresa a cuyo nombre se emiten las facturas. Con o sin guion; también se acepta el CUI de 13 dígitos." />
                    <fieldset>
                        <legend class="etiqueta">Régimen fiscal</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach ($regimenes as $regimen)
                                <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-stone-200 transition has-checked:bg-marca-50 has-checked:ring-2 has-checked:ring-marca-600">
                                    <input type="radio" name="regimen_fiscal" value="{{ $regimen->value }}" class="mt-0.5 accent-marca-700"
                                        @checked(old('regimen_fiscal', $tienda->regimen_fiscal->value) === $regimen->value)>
                                    <span>
                                        <span class="block text-sm font-semibold text-stone-900">{{ $regimen->etiqueta() }}</span>
                                        <span class="block text-xs text-stone-500">
                                            {{ $regimen === App\Enums\RegimenFiscal::General ? 'Emite FACT con el IVA desglosado.' : 'Emite FPEQ, sin desglose de impuesto.' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('regimen_fiscal')<p class="error-campo">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-campo nombre="codigo_establecimiento" etiqueta="Código de establecimiento" tipo="number" :valor="$tienda->codigo_establecimiento" min="1" max="9999"
                            ayuda="El número del establecimiento en su RTU de la SAT. Casi siempre es 1." />
                        <div>
                            <label for="campo-escenario-isr" class="etiqueta">Régimen de ISR</label>
                            <select id="campo-escenario-isr" name="escenario_isr" class="entrada">
                                @foreach ($escenariosIsr as $valor => $descripcion)
                                    <option value="{{ $valor }}" @selected((int) old('escenario_isr', $escenarioIsr) === $valor)>{{ $descripcion }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-stone-500">Va como frase en sus facturas del régimen general.</p>
                            @error('escenario_isr')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="tarjeta">
                <div class="border-b border-stone-100 px-6 py-4"><h2 class="text-sm font-semibold text-stone-900">Ubicación</h2></div>
                <div class="space-y-5 p-6">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="campo-departamento" class="etiqueta">Departamento <span class="font-normal text-stone-400">(opcional)</span></label>
                            <select id="campo-departamento" name="departamento_id" class="entrada" data-departamento-selector="campo-municipio">
                                <option value="">Elija un departamento</option>
                                @foreach ($departamentos as $departamento)
                                    <option value="{{ $departamento->id }}" @selected((string) old('departamento_id', $tienda->departamento_id) === (string) $departamento->id)>{{ $departamento->nombre }}</option>
                                @endforeach
                            </select>
                            @error('departamento_id')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="campo-municipio" class="etiqueta">Municipio <span class="font-normal text-stone-400">(opcional)</span></label>
                            <select id="campo-municipio" name="municipio_id" class="entrada">
                                <option value="">Elija un municipio</option>
                                @foreach ($municipios as $municipio)
                                    <option value="{{ $municipio->id }}" data-departamento="{{ $municipio->departamento_id }}"
                                        @selected((string) old('municipio_id', $tienda->municipio_id) === (string) $municipio->id)>{{ $municipio->nombre }}</option>
                                @endforeach
                            </select>
                            @error('municipio_id')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <x-campo nombre="direccion" etiqueta="Dirección física del negocio" :valor="$tienda->direccion" maxlength="255" placeholder="4a. avenida 5-10, zona 1"
                        ayuda="La factura electrónica (FEL) exige la dirección del establecimiento que vende. También se muestra al pie de su tienda y sirve como punto de origen de sus envíos." />
                    <x-mapa-elegir etiqueta="Su tienda en el mapa" :latitud="$tienda->latitud" :longitud="$tienda->longitud"
                        ayuda="Toque el mapa donde está su negocio, o use su ubicación si está ahí. Sus compradores la ven en la página «Nuestras ubicaciones», con «Cómo llegar»." />
                    <p class="text-sm text-stone-600">¿Tiene más de un local? <a href="#tiendas-fisicas" class="font-medium text-marca-700 hover:underline">Vea y agregue sus otras tiendas físicas</a>, y decida si su tienda muestra la página «Nuestras ubicaciones».</p>
                </div>
            </section>

            <div class="flex justify-end">
                <x-boton data-texto-enviando="Guardando…">Guardar cambios</x-boton>
            </div>
        </div>

        <aside class="space-y-6">
            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Enlace de su tienda</h2>
                @if ($puedeCambiarEnlace)
                    {{-- Va en su propio formulario (form="form-enlace"): no se mezcla con los datos de la tienda. --}}
                    <label for="campo-slug" class="sr-only">Enlace de su tienda</label>
                    <div class="mt-3 flex items-center rounded-lg bg-white ring-1 ring-stone-300 focus-within:ring-2 focus-within:ring-marca-500">
                        <span class="pl-3 font-mono text-sm text-stone-400">/tienda/</span>
                        <input id="campo-slug" name="slug" form="form-enlace" value="{{ old('slug', $tienda->slug) }}" maxlength="60" required autocomplete="off"
                            class="min-w-0 flex-1 rounded-r-lg border-0 bg-transparent py-2.5 pr-3 pl-0.5 font-mono text-sm text-stone-800 focus:ring-0">
                    </div>
                    @error('slug')<p class="error-campo">{{ $message }}</p>@enderror
                    <p class="mt-3 text-xs leading-relaxed text-stone-500">Minúsculas, números y guiones. Al cambiarlo, el enlace anterior deja de funcionar: avise a sus clientes.</p>
                    <button type="submit" form="form-enlace" class="boton boton-secundario boton-chico mt-3" data-texto-enviando="Guardando…">Cambiar enlace</button>
                @else
                    <p class="mt-3 rounded-lg bg-stone-50 px-4 py-3 font-mono text-sm break-all text-stone-800 ring-1 ring-stone-200">/tienda/{{ $tienda->slug }}</p>
                    <p class="mt-3 flex items-start gap-2 text-xs leading-relaxed text-stone-500">
                        <x-icono nombre="candado" clase="mt-0.5 size-3.5 shrink-0" />
                        <span>Sale del nombre de su tienda. <strong class="font-semibold text-stone-700">Disponible en los planes de pago:</strong> elegir un enlace propio.</span>
                    </p>
                @endif
                <dl class="mt-6 space-y-3 border-t border-stone-100 pt-5 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Creada</dt><dd class="text-stone-800"><x-fecha :valor="$tienda->created_at" formato="j M Y" /></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Estado</dt><dd><x-insignia :tono="$tienda->estado->tono()">{{ $tienda->estado->etiqueta() }}</x-insignia></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-stone-500">Moneda</dt><dd class="text-stone-800">{{ $tienda->moneda }}</dd></div>
                </dl>
            </section>
        </aside>
    </form>

    {{-- Fuera del formulario principal: cada acción tiene el suyo y no se mezcla con los datos de la tienda. --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section id="tiendas-fisicas" class="tarjeta scroll-mt-24">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Sus tiendas físicas</h2>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">La principal es la de «Ubicación», arriba. Agregue aquí sus otros locales: aparecen en «Nuestras ubicaciones» y sus compradores pueden recoger ahí sin pagar envío.</p>
            </div>

            <form method="POST" action="{{ route('panel.tienda.ubicaciones') }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/60 px-6 py-4" data-envio-unico>
                @csrf
                @method('PUT')
                <input type="hidden" name="mostrar_ubicaciones" value="{{ $mostrarUbicaciones ? '0' : '1' }}">
                <div class="min-w-0 text-sm">
                    <p class="flex items-center gap-2 font-medium text-stone-900">
                        Página «Nuestras ubicaciones»
                        <x-insignia :tono="$mostrarUbicaciones ? 'exito' : 'neutro'">{{ $mostrarUbicaciones ? 'Visible' : 'Oculta' }}</x-insignia>
                    </p>
                    <p class="mt-0.5 text-xs text-stone-500">
                        @if (! $mostrarUbicaciones)
                            Si vende solo en línea, déjela oculta.
                        @elseif ($hayUbicaciones)
                            Un mapa con todas sus tiendas, enlazado desde el menú de su tienda.
                        @else
                            Aparecerá cuando marque su tienda en el mapa o agregue una tienda física.
                        @endif
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($mostrarUbicaciones && $hayUbicaciones)
                        <x-boton variante="fantasma" chico :href="route('vitrina.ubicaciones', ['tienda' => $tienda->slug])" target="_blank" rel="noopener">Verla</x-boton>
                    @endif
                    <x-boton variante="secundario" chico data-texto-enviando="Guardando…">{{ $mostrarUbicaciones ? 'Ocultar la página' : 'Mostrar la página' }}</x-boton>
                </div>
            </form>

            @if ($puntos->isEmpty())
                <p class="px-6 py-5 text-sm text-stone-500">Todavía no tiene otras tiendas físicas.</p>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach ($puntos as $punto)
                        <li class="flex items-start justify-between gap-4 px-6 py-4 {{ $punto->activo ? '' : 'opacity-60' }}">
                            <div class="min-w-0 text-sm">
                                <p class="flex flex-wrap items-center gap-2 font-medium text-stone-900">
                                    {{ $punto->nombre }}
                                    @unless ($punto->activo)<x-insignia tono="neutro" :punto="false">Inactiva</x-insignia>@endunless
                                    @if ($punto->latitud === null)<x-insignia tono="aviso" :punto="false">Sin punto en el mapa</x-insignia>@endif
                                </p>
                                <p class="text-stone-600">{{ $punto->direccion }}@if ($punto->municipio), {{ $punto->municipio->nombre }}@endif</p>
                                @if ($punto->horario)<p class="text-xs text-stone-500">{{ $punto->horario }}</p>@endif
                            </div>
                            @if ($bloqueoPuntos === null)
                                @can('update', $punto)<x-boton variante="fantasma" chico :href="route('panel.puntos-retiro.edit', $punto)">Editar</x-boton>@endcan
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="border-t border-stone-100 px-6 py-4">
                @if ($bloqueoPuntos !== null)
                    <p class="flex items-start gap-2 text-xs leading-relaxed text-stone-500">
                        <x-icono nombre="candado" clase="mt-0.5 size-3.5 shrink-0" /> <span>Para agregar tiendas físicas: {{ $bloqueoPuntos }}</span>
                    </p>
                @else
                    @can('create', App\Models\PuntoRetiro::class)
                        <x-boton variante="secundario" chico icono="mas" :href="route('panel.puntos-retiro.create')">Agregar otra tienda física</x-boton>
                    @endcan
                @endif
            </div>
        </section>

        <section id="aviso-stock" class="tarjeta scroll-mt-24 self-start">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Aviso de poco stock</h2>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">La campanita le avisa cuando un producto baja de este mínimo, y el inicio del panel le muestra cuáles son.</p>
            </div>
            <form method="POST" action="{{ route('panel.tienda.aviso-stock') }}" class="space-y-4 px-6 py-5" data-envio-unico>
                @csrf
                @method('PUT')
                <div>
                    <label for="minimo" class="etiqueta">Avisarme cuando queden</label>
                    <div class="mt-1.5 flex items-center gap-2">
                        <input id="minimo" name="minimo" type="number" inputmode="numeric" min="0" max="{{ App\Servicios\Catalogo\ServicioAvisoStock::MINIMO_MAXIMO }}" required
                            value="{{ old('minimo', $avisoStock['minimo']) }}" class="entrada mt-0 w-24" aria-describedby="minimo-ayuda">
                        <span class="text-sm text-stone-600">unidades o menos</span>
                    </div>
                    <p id="minimo-ayuda" class="mt-1 text-xs text-stone-500">Con 0, solo cuando un producto se agote.</p>
                    @error('minimo')<p class="mt-1 text-xs text-peligro-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-start gap-2 text-sm text-stone-700">
                    <input type="hidden" name="correo" value="0">
                    <input type="checkbox" name="correo" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('correo', $avisoStock['correo']))>
                    <span>También por correo: un resumen al día, solo si hay algo que reponer.</span>
                </label>
                <x-boton variante="secundario" chico data-texto-enviando="Guardando…">Guardar</x-boton>
            </form>
        </section>
    </div>

    @if ($puedeCambiarEnlace)
        <form id="form-enlace" method="POST" action="{{ route('panel.tienda.enlace') }}" hidden>
            @csrf
            @method('PUT')
        </form>
    @endif
</x-layouts.panel>
