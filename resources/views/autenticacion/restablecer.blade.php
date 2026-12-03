@php($area ??= 'panel')
<x-layouts.invitado :area="$area" titulo="Elija su contraseña" subtitulo="Al menos 10 caracteres, con mayúsculas, minúsculas y números.">
    <form method="POST" action="{{ route($area.'.contrasena.actualizar') }}" class="space-y-5" data-envio-unico>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$email" requerido autocomplete="username" />
        <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" requerido autocomplete="new-password" autofocus />
        <x-campo nombre="password_confirmation" etiqueta="Confirme la contraseña" tipo="password" requerido autocomplete="new-password" />
        <x-boton class="w-full" data-texto-enviando="Guardando…">Guardar contraseña</x-boton>
    </form>
</x-layouts.invitado>
