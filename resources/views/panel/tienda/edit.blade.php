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
                        ayuda="Toque el mapa donde está su negocio, o use su ubicación si está ahí. Sus compradores la verán al pie de la tienda." />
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
    @if ($puedeCambiarEnlace)
        <form id="form-enlace" method="POST" action="{{ route('panel.tienda.enlace') }}" hidden>
            @csrf
            @method('PUT')
        </form>
    @endif
</x-layouts.panel>
