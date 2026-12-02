<h1 class="text-2xl font-bold tracking-tight">Ordene su catálogo en categorías</h1>
<p class="mt-2 text-stone-600">Cada producto va en una categoría, y el menú de su tienda las muestra. Cree al menos una; puede agregar subcategorías después.</p>

@if ($categorias->isNotEmpty())
    <div class="mt-6">
        <p class="etiqueta">Sus categorías</p>
        <p class="ayuda mt-0">¿Eligió una por error? Pulse la ✕ para quitarla.</p>
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($categorias as $categoria)
                <li class="inline-flex items-center gap-1 rounded-full bg-marca-50 py-1 pr-1 pl-3 text-sm font-medium text-marca-800 ring-1 ring-marca-200">
                    <x-icono nombre="check" clase="size-3.5" /> {{ $categoria->nombre }}
                    <form method="POST" action="{{ route('panel.asistente.categoria.quitar', $categoria) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="grid size-6 place-items-center rounded-full text-marca-700 hover:bg-marca-100 hover:text-red-700"
                            aria-label="Quitar «{{ $categoria->nombre }}»" title="Quitar «{{ $categoria->nombre }}»">
                            <x-icono nombre="cerrar" clase="size-3.5" />
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    </div>
@endif

@php($pendientes = collect($sugeridas)->reject(fn (string $nombre) => $categorias->contains(fn ($c) => mb_strtolower($c->nombre) === mb_strtolower($nombre))))
@if ($pendientes->isNotEmpty())
    <div class="mt-6">
        <p class="etiqueta">Ideas para su tipo de tienda</p>
        <p class="ayuda mt-0">Pulse una para crearla.</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($pendientes as $sugerida)
                <form method="POST" action="{{ route('panel.asistente.categoria') }}">
                    @csrf
                    <input type="hidden" name="nombre" value="{{ $sugerida }}">
                    <button type="submit" class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1.5 text-sm font-medium text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50 hover:ring-marca-400">
                        <x-icono nombre="mas" clase="size-3.5" /> {{ $sugerida }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif

<form method="POST" action="{{ route('panel.asistente.categoria') }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end" data-envio-unico>
    @csrf
    <x-campo class="flex-1" nombre="nombre" etiqueta="Otra categoría" maxlength="80" placeholder="Escriba el nombre" requerido />
    <x-boton variante="secundario" icono="mas" data-texto-enviando="Creando…">Crear</x-boton>
</form>
