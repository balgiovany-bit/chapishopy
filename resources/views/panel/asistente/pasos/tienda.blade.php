<h1 class="text-2xl font-bold tracking-tight">Cuéntenos de su tienda</h1>
<p class="mt-2 text-stone-600">Con esto le preparamos los datos de sus productos, sus facturas y la forma de contactarle.</p>

<form method="POST" action="{{ route('panel.asistente.tienda') }}" class="mt-6 space-y-6" data-envio-unico>
    @csrf
    <fieldset>
        <legend class="etiqueta">¿Qué vende?</legend>
        <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($rubros as $rubro)
                <label class="group relative cursor-pointer">
                    <input type="radio" name="rubro" value="{{ $rubro->value }}" class="peer sr-only" @checked(old('rubro', $tienda->rubro?->value) === $rubro->value)>
                    <span class="block h-full rounded-xl bg-white p-3 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                        <span class="block text-sm font-semibold text-stone-900">{{ $rubro->etiqueta() }}</span>
                        <span class="mt-0.5 block text-xs text-stone-500">{{ ucfirst($rubro->ejemplo()) }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('rubro')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-campo nombre="telefono" etiqueta="Teléfono o WhatsApp de la tienda" tipo="tel" requerido :valor="$tienda->telefono" placeholder="5555 5555"
            ayuda="Sus compradores lo verán para consultarle." />
        <x-campo nombre="nit" etiqueta="NIT de la tienda" requerido :valor="$tienda->nit" placeholder="1234567-8"
            ayuda="El que sale en sus facturas. Con o sin guion." />
    </div>

    <fieldset>
        <legend class="etiqueta">¿Cómo factura?</legend>
        <div class="mt-2 grid gap-2 sm:grid-cols-2">
            @foreach ($regimenes as $regimen)
                <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3 text-sm ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:ring-2 has-checked:ring-marca-600">
                    <input type="radio" name="regimen_fiscal" value="{{ $regimen->value }}" class="accent-marca-700" @checked(old('regimen_fiscal', $tienda->regimen_fiscal?->value ?? 'general') === $regimen->value)>
                    {{ $regimen->etiqueta() }}
                </label>
            @endforeach
        </div>
        <p class="ayuda">Si no está seguro, revise su constancia de inscripción (RTU) de la SAT.</p>
    </fieldset>

    <div>
        <p class="etiqueta">¿Dónde está su tienda?</p>
        <x-campos-ubicacion class="mt-2" :departamentos="$departamentos" :municipios="$municipios" :departamento-id="$tienda->departamento_id" :municipio-id="$tienda->municipio_id" prefijo="tienda" />
        <x-campo class="mt-4" nombre="direccion" etiqueta="Dirección" :valor="$tienda->direccion" maxlength="255" placeholder="6a. avenida 1-20 zona 1" />
        <x-mapa-elegir class="mt-4" etiqueta="Su tienda en el mapa" :latitud="$tienda->latitud" :longitud="$tienda->longitud"
            ayuda="Toque el mapa donde está su negocio, o use su ubicación si está ahí. Sus compradores la verán al pie de la tienda." />
    </div>

    <x-boton icono="flecha-derecha" data-texto-enviando="Guardando…">Guardar y seguir</x-boton>
</form>
