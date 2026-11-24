@php($esPlataforma = $area === 'plataforma')
<x-layouts.invitado
    :area="$area"
    :titulo="$esPlataforma ? 'Ingreso de administradores' : 'Ingrese a su panel'"
    :subtitulo="$esPlataforma ? 'Solo para el equipo de la plataforma.' : 'Administre su catálogo, pedidos y clientes.'">

    <form method="POST" action="{{ route($area.'.ingresar.store') }}" class="space-y-5" data-envio-unico novalidate>
        @csrf
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="username" autofocus placeholder="usted@comercio.gt" />

        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="current-password">
            @unless ($esPlataforma)
                <x-slot:accesorio>
                    <a href="{{ route('panel.contrasena.solicitar') }}" class="text-xs font-semibold text-marca-700 hover:text-marca-800">¿Olvidó su contraseña?</a>
                </x-slot:accesorio>
            @endunless
        </x-campo>

        <x-boton class="w-full" data-texto-enviando="Verificando…">Ingresar</x-boton>
    </form>

    @unless ($esPlataforma)
        <p class="mt-8 text-center text-sm text-stone-600">
            ¿Aún no vende en línea?
            <a href="{{ route('registro.create') }}" class="font-semibold text-marca-700 hover:text-marca-800">Cree su tienda</a>
        </p>
    @endunless
</x-layouts.invitado>
