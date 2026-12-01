<x-layouts.panel :titulo="$marca->nombre" modulo="catalogo">
    <a href="{{ route('panel.marcas.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Marcas
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$marca->nombre" :descripcion="'/marca/'.$marca->slug" />

    <div class="mt-8 grid max-w-4xl gap-6 lg:grid-cols-[1fr_18rem] lg:items-start">
        <form method="POST" action="{{ route('panel.marcas.update', $marca) }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            @method('PUT')
            <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="80" :valor="$marca->nombre" />
            <div class="flex justify-end"><x-boton data-texto-enviando="Guardando…">Guardar</x-boton></div>
        </form>

        <form method="POST" action="{{ route('panel.marcas.destroy', $marca) }}" class="tarjeta p-6" data-confirmar="¿Eliminar la marca {{ $marca->nombre }}? Sus productos quedarán sin marca.">
            @csrf
            @method('DELETE')
            <h2 class="text-sm font-semibold text-stone-900">Eliminar</h2>
            <p class="mt-1 text-xs text-stone-500">Los productos no se borran: solo quedan sin marca.</p>
            <x-boton variante="peligro" class="mt-4 w-full">Eliminar marca</x-boton>
        </form>
    </div>
</x-layouts.panel>
