@php($estilo = $tema->plantilla->value)
<x-layouts.vitrina :titulo="$marca->nombre" :descripcion="'Productos '.$marca->nombre.' en '.$tiendaPublica->nombre"
    :canonica="route('vitrina.marca', ['marca' => $marca->slug])">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('vitrina.portada') }}" class="hover:text-stone-900">Inicio</a></li>
                <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                <li class="font-medium text-stone-800" aria-current="page">{{ $marca->nombre }}</li>
            </ol>
        </nav>

        <header class="mt-5 {{ $estilo === 'minimalista' ? 'text-center' : '' }}">
            <p class="text-xs font-semibold tracking-[0.18em] text-tienda-tinta uppercase">Marca</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-stone-900">{{ $marca->nombre }}</h1>
            <p class="mt-1.5 text-sm text-stone-500">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</p>
        </header>

        @if ($productos->isEmpty())
            <x-estado-vacio class="mt-8" icono="etiqueta" titulo="Aún no hay productos de esta marca">
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda">Volver al inicio</a>
            </x-estado-vacio>
        @else
            <x-vitrina.rejilla :productos="$productos" :estilo="$estilo" class="mt-8" />
            {{ $productos->links('vitrina.partials.paginacion') }}
        @endif
    </div>
</x-layouts.vitrina>
