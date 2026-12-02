<x-layouts.panel titulo="Editar punto de retiro">
    <a href="{{ route('panel.envios.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Envíos
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$punto->nombre" />

    <form method="POST" action="{{ route('panel.puntos-retiro.update', $punto) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @method('PUT')
        <div class="space-y-5 p-6">
            <x-campo nombre="nombre" etiqueta="Nombre" :valor="$punto->nombre" requerido maxlength="120" />
            <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" :departamento-id="$punto->departamento_id" :municipio-id="$punto->municipio_id" prefijo="punto" />
            <x-campo nombre="direccion" etiqueta="Dirección" :valor="$punto->direccion" requerido maxlength="255" />
            <x-campo nombre="horario" etiqueta="Horario" :valor="$punto->horario" maxlength="160" />
            <x-mapa-elegir etiqueta="Dónde está, en el mapa" :latitud="$punto->latitud" :longitud="$punto->longitud"
                ayuda="Los compradores lo ven en «Dónde conseguirlo» de los productos que solo están en vitrina." />
            <label class="flex items-center gap-3 text-sm text-stone-700">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" class="size-4 rounded accent-marca-700" @checked(old('activo', $punto->activo))>
                Activo: aparece como opción de retiro en el checkout
            </label>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="route('panel.envios.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
        </div>
    </form>
</x-layouts.panel>
