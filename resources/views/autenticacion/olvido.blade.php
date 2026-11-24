<x-layouts.invitado titulo="Restablecer contraseña" subtitulo="Le enviaremos un enlace a su correo para elegir una contraseña nueva.">
    <form method="POST" action="{{ route('panel.contrasena.enviar') }}" class="space-y-5" data-envio-unico>
        @csrf
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="email" autofocus />
        <x-boton class="w-full" data-texto-enviando="Enviando…">Enviar enlace</x-boton>
    </form>

    <p class="mt-8 text-center text-sm">
        <a href="{{ route('panel.ingresar') }}" class="font-semibold text-stone-600 hover:text-stone-900">Volver al ingreso</a>
    </p>
</x-layouts.invitado>
