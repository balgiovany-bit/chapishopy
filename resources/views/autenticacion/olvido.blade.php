@php($area ??= 'panel')
<x-layouts.invitado :area="$area" titulo="Restablecer contraseña"
    :subtitulo="$area === 'plataforma' ? 'Le enviaremos un enlace a su correo. Al entrar se le seguirá pidiendo el código de su aplicación de autenticación.' : 'Le enviaremos un enlace a su correo para elegir una contraseña nueva.'">
    <form method="POST" action="{{ route($area.'.contrasena.enviar') }}" class="space-y-5" data-envio-unico>
        @csrf
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="email" autofocus />
        <x-boton class="w-full" data-texto-enviando="Enviando…">Enviar enlace</x-boton>
    </form>

    <p class="mt-8 text-center text-sm">
        <a href="{{ route($area.'.ingresar') }}" class="font-semibold text-stone-600 hover:text-stone-900">Volver al ingreso</a>
    </p>
</x-layouts.invitado>
