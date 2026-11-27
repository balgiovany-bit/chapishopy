<x-layouts.vitrina titulo="Recuperar contraseña">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Recuperar su contraseña</h1>
        <p class="mt-2 text-sm text-stone-600">Le enviaremos un enlace para definir una nueva.</p>

        <form method="POST" action="{{ route('vitrina.cuenta.recuperar.store') }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200" data-envio-unico>
            @csrf
            <x-campo nombre="email" etiqueta="Correo" tipo="email" requerido autocomplete="email" />
            <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Enviando…">Enviar enlace</button>
        </form>
    </div>
</x-layouts.vitrina>
