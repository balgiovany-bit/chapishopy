<x-layouts.panel titulo="Editar tarifa">
    <a href="{{ route('panel.envios.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Envíos
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Editar tarifa" />

    <form method="POST" action="{{ route('panel.tarifas.update', $tarifa) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @method('PUT')
        <div class="space-y-5 p-6">
            <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" :departamento-id="$tarifa->departamento_id" :municipio-id="$tarifa->municipio_id" municipio-opcional prefijo="tarifa" />
            <div class="grid gap-4 sm:grid-cols-3">
                <x-campo nombre="costo" etiqueta="Costo (Q)" :valor="$tarifa->costo" requerido inputmode="decimal" />
                <x-campo nombre="dias_estimados" etiqueta="Días" tipo="number" min="0" max="60" :valor="$tarifa->dias_estimados" />
                <x-campo nombre="monto_envio_gratis" etiqueta="Gratis desde (Q)" :valor="$tarifa->monto_envio_gratis" inputmode="decimal" />
            </div>
            <label class="flex items-center gap-3 text-sm text-stone-700">
                <input type="hidden" name="activa" value="0">
                <input type="checkbox" name="activa" value="1" class="size-4 rounded accent-marca-700" @checked(old('activa', $tarifa->activa))>
                Activa: los compradores pueden elegir esta zona
            </label>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="route('panel.envios.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
        </div>
    </form>
</x-layouts.panel>
