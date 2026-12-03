<x-layouts.vitrina titulo="Promociones por correo">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        <div class="rounded-caja bg-white p-6 ring-1 ring-stone-200">
            @if ($listo)
                <h1 class="text-xl font-bold tracking-tight text-stone-900">Ya no le enviaremos promociones</h1>
                <p class="mt-2 text-sm text-stone-600">
                    {{ $cliente->email }} seguirá recibiendo los avisos de sus pedidos, pero no promociones.
                    Si cambia de opinión, puede volver a activarlas en «Mi cuenta».
                </p>
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda mt-6 w-full">Volver a la tienda</a>
            @else
                <h1 class="text-xl font-bold tracking-tight text-stone-900">Dejar de recibir promociones</h1>
                <p class="mt-2 text-sm text-stone-600">
                    Para {{ $cliente->email }}. Los avisos de sus pedidos le seguirán llegando.
                </p>
                {{-- El enlace firmado es la acción del formulario: sin él, no se acepta. --}}
                <form method="POST" action="{{ $accion }}" class="mt-6" data-envio-unico>
                    @csrf
                    <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Guardando…">Dejar de recibir promociones</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.vitrina>
