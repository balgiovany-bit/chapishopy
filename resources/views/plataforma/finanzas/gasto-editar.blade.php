<x-layouts.plataforma titulo="Editar gasto">
    <x-encabezado-pagina antetitulo="Finanzas" titulo="Editar gasto"
        descripcion="Si el precio cambió desde cierta fecha, ponga fin a este gasto y registre uno nuevo: así los meses pasados no cambian." />

    <form method="POST" action="{{ route('plataforma.finanzas.gastos.update', $gasto) }}" class="tarjeta mt-8 max-w-xl space-y-5 p-6" data-envio-unico>
        @csrf
        @method('PUT')
        @include('plataforma.finanzas._formulario-gasto', ['gasto' => $gasto])
        <div class="flex justify-end gap-2">
            <x-boton :href="route('plataforma.finanzas.gastos.index')" variante="secundario">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
        </div>
    </form>
</x-layouts.plataforma>
