<x-layouts.plataforma titulo="Agregar al equipo">
    <a href="{{ route('plataforma.equipo.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Equipo
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Agregar al equipo"
        descripcion="Usted define una contraseña temporal y se la entrega por un medio seguro. En su primer ingreso, la persona activa su doble factor y puede cambiar la contraseña en Seguridad." />

    <form method="POST" action="{{ route('plataforma.equipo.store') }}" class="mt-8 max-w-3xl space-y-6" data-envio-unico>
        @csrf
        <section class="tarjeta space-y-5 p-6">
            <x-campo nombre="nombre" etiqueta="Nombre completo" requerido maxlength="120" autofocus />
            <x-campo nombre="email" etiqueta="Correo" tipo="email" requerido autocomplete="off" />
            @include('plataforma.equipo.campo-rol', ['actual' => old('rol', 'soporte')])
            <div class="grid gap-5 sm:grid-cols-2">
                <x-campo nombre="password" etiqueta="Contraseña temporal" tipo="password" requerido autocomplete="new-password"
                    ayuda="Al menos 12 caracteres, con mayúsculas, minúsculas y números." />
                <x-campo nombre="password_confirmation" etiqueta="Repita la contraseña" tipo="password" requerido autocomplete="new-password" />
            </div>
        </section>
        <div class="flex justify-end gap-3">
            <x-boton variante="secundario" :href="route('plataforma.equipo.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Agregar al equipo</x-boton>
        </div>
    </form>
</x-layouts.plataforma>
