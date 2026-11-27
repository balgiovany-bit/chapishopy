<x-layouts.vitrina titulo="Nueva contraseña">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Nueva contraseña</h1>
        <p class="mt-2 text-sm text-stone-600">Para {{ $cliente->email }}.</p>

        {{-- El enlace firmado es la acción del formulario: sin él, no se acepta. --}}
        <form method="POST" action="{{ $accion }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200" data-envio-unico>
            @csrf
            <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" requerido autocomplete="new-password" ayuda="Al menos 10 caracteres, con letras y números." />
            <x-campo nombre="password_confirmation" etiqueta="Confírmela" tipo="password" requerido autocomplete="new-password" />
            <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Guardando…">Guardar contraseña</button>
        </form>
    </div>
</x-layouts.vitrina>
