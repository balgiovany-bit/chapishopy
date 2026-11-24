<x-layouts.panel titulo="Mi tienda">
    <x-encabezado-pagina antetitulo="Administración" titulo="Mi tienda" descripcion="Datos generales que verán sus clientes." />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <form method="POST" action="{{ route('panel.tienda.update') }}" class="tarjeta" data-envio-unico>
            @csrf
            @method('PUT')
            <div class="space-y-5 p-6">
                <x-campo nombre="nombre" etiqueta="Nombre de la tienda" :valor="$tienda->nombre" requerido maxlength="120" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-campo nombre="correo_contacto" etiqueta="Correo de contacto" tipo="email" :valor="$tienda->correo_contacto" />
                    <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$tienda->telefono" placeholder="2222 3333" />
                </div>
            </div>
            <div class="flex justify-end border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
            </div>
        </form>

        <aside class="tarjeta p-6">
            <h2 class="text-sm font-semibold text-stone-900">Dirección de la tienda</h2>
            <p class="mt-3 rounded-lg bg-stone-50 px-4 py-3 font-mono text-sm text-stone-800 ring-1 ring-stone-200">{{ $tienda->slug }}</p>
            <p class="mt-3 text-xs leading-relaxed text-stone-500">Es la parte de la URL que identifica su tienda. Para cambiarla, escriba a soporte: un cambio rompe los enlaces que sus clientes ya tienen.</p>
            <dl class="mt-6 space-y-3 border-t border-stone-100 pt-5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-stone-500">Creada</dt><dd class="text-stone-800"><x-fecha :valor="$tienda->created_at" formato="j M Y" /></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500">Estado</dt><dd><x-insignia :tono="$tienda->estado->tono()">{{ $tienda->estado->etiqueta() }}</x-insignia></dd></div>
            </dl>
        </aside>
    </div>
</x-layouts.panel>
