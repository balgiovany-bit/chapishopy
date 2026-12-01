<h1 class="text-2xl font-bold tracking-tight">¿Cómo le llegan los pedidos al comprador?</h1>
<p class="mt-2 text-stone-600">Elija una o las dos. Después puede poner costos distintos por departamento o municipio en «Envíos».</p>

@if ($tarifas > 0 || $puntos->isNotEmpty())
    <p class="mt-4 rounded-lg bg-marca-50 px-4 py-3 text-sm text-marca-900 ring-1 ring-marca-200">
        Ya tiene {{ $tarifas }} {{ $tarifas === 1 ? 'tarifa de envío' : 'tarifas de envío' }}
        @if ($puntos->isNotEmpty()) y {{ $puntos->count() }} {{ $puntos->count() === 1 ? 'lugar de retiro' : 'lugares de retiro' }}@endif.
    </p>
@endif

<form method="POST" action="{{ route('panel.asistente.entrega') }}" class="mt-6 space-y-6" data-envio-unico>
    @csrf
    <fieldset class="rounded-xl p-5 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-marca-600">
        <legend class="sr-only">Envío a domicilio</legend>
        <label class="flex items-start gap-3">
            <input type="checkbox" name="envio" value="1" class="mt-1 size-4 rounded accent-marca-700" @checked(old('envio', true))>
            <span>
                <span class="block font-semibold text-stone-900">Envío a domicilio</span>
                <span class="block text-sm text-stone-500">El mismo costo a todo el país, con la empresa de envío que usted use.</span>
            </span>
        </label>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-campo nombre="costo" etiqueta="Costo del envío (Q)" inputmode="decimal" placeholder="35.00" ayuda="Escriba 0 si el envío es gratis." />
            <x-campo nombre="dias_estimados" etiqueta="Días que tarda" inputmode="numeric" placeholder="3" />
        </div>
        @error('envio')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <fieldset class="rounded-xl p-5 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-marca-600">
        <legend class="sr-only">Retiro en tienda</legend>
        <label class="flex items-start gap-3">
            <input type="checkbox" name="retiro" value="1" class="mt-1 size-4 rounded accent-marca-700" @checked(old('retiro'))>
            <span>
                <span class="block font-semibold text-stone-900">Retiro en tienda</span>
                <span class="block text-sm text-stone-500">El comprador pasa a recogerlo, sin costo. Le avisamos con un código cuando esté listo.</span>
            </span>
        </label>
        <div class="mt-4 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="punto_nombre" etiqueta="Nombre del lugar" maxlength="120" placeholder="Tienda zona 1" />
                <x-campo nombre="punto_horario" etiqueta="Horario" maxlength="160" placeholder="Lunes a sábado de 9 a 17" />
            </div>
            <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" prefijo="punto" campo="punto_" />
            <x-campo nombre="punto_direccion" etiqueta="Dirección" maxlength="255" placeholder="5a. calle 2-30 zona 1" />
        </div>
    </fieldset>

    <x-boton icono="flecha-derecha" data-texto-enviando="Guardando…">Guardar y seguir</x-boton>
</form>
