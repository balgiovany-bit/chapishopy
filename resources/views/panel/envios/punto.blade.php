{{-- Agregar o editar una tienda física (punto de retiro). Se llega desde «Mi tienda» o desde Envíos, y se vuelve a «Mi tienda». --}}
@php
    $nueva = ! $punto->exists;
    $volver = route('panel.tienda.edit').'#tiendas-fisicas';
@endphp
<x-layouts.panel :titulo="$nueva ? 'Agregar tienda física' : 'Editar tienda física'">
    <a href="{{ $volver }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Mi tienda
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$nueva ? 'Agregar tienda física' : $punto->nombre"
        :descripcion="$nueva ? 'Otro local donde sus compradores pueden verlo, recoger sus compras o conseguir lo que solo vende en tienda.' : null" />

    <form method="POST" action="{{ $nueva ? route('panel.puntos-retiro.store') : route('panel.puntos-retiro.update', $punto) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @unless ($nueva)
            @method('PUT')
        @endunless
        <div class="space-y-5 p-6">
            <x-campo nombre="nombre" etiqueta="Nombre" :valor="$punto->nombre" requerido maxlength="120" placeholder="Sucursal zona 10" />
            <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" :departamento-id="$punto->departamento_id" :municipio-id="$punto->municipio_id" prefijo="punto" />
            <x-campo nombre="direccion" etiqueta="Dirección" :valor="$punto->direccion" requerido maxlength="255" />
            <x-campo nombre="horario" etiqueta="Horario" :valor="$punto->horario" maxlength="160" placeholder="Lunes a viernes de 9:00 a 17:00" />
            <x-mapa-elegir etiqueta="Dónde está, en el mapa" :latitud="$punto->latitud" :longitud="$punto->longitud"
                ayuda="Toque el mapa donde está, o use su ubicación si está ahí. Sus compradores la ven en «Nuestras ubicaciones» y en «Dónde conseguirlo» de los productos que solo vende en tienda." />
            <label class="flex items-center gap-3 text-sm text-stone-700">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" class="size-4 rounded accent-marca-700" @checked(old('activo', $punto->activo))>
                Activa: aparece en «Nuestras ubicaciones» y se puede elegir para recoger en el checkout
            </label>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="$volver">Cancelar</x-boton>
            <x-boton :icono="$nueva ? 'mas' : null" data-texto-enviando="Guardando…">{{ $nueva ? 'Agregar tienda física' : 'Guardar' }}</x-boton>
        </div>
    </form>
</x-layouts.panel>
