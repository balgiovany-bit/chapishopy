@php($estilo = $tema->plantilla->value)
<x-layouts.vitrina :titulo="$categoria->nombre" :descripcion="$categoria->nombre.' en '.$tiendaPublica->nombre"
    :canonica="route('vitrina.categoria', ['categoria' => $categoria->slug])">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('vitrina.portada') }}" class="hover:text-stone-900">Inicio</a></li>
                @if ($categoria->padre)
                    <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                    <li><a href="{{ route('vitrina.categoria', ['categoria' => $categoria->padre->slug]) }}" class="hover:text-stone-900">{{ $categoria->padre->nombre }}</a></li>
                @endif
                <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                <li class="font-medium text-stone-800" aria-current="page">{{ $categoria->nombre }}</li>
            </ol>
        </nav>

        <header class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between {{ $estilo === 'minimalista' ? 'sm:flex-col sm:items-center sm:text-center' : '' }}">
            <div>
                <h1 class="{{ $estilo === 'minimalista' ? 'font-titulos text-4xl' : 'text-3xl font-bold tracking-tight' }} text-stone-900">{{ $categoria->nombre }}</h1>
                <p class="mt-1.5 text-sm text-stone-500">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</p>
            </div>
        </header>

        @if ($categoria->hijas->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2 {{ $estilo === 'minimalista' ? 'justify-center' : '' }}">
                @foreach ($categoria->hijas as $hija)
                    <a href="{{ route('vitrina.categoria', ['categoria' => $hija->slug]) }}"
                        class="rounded-full bg-white px-4 py-2 text-sm font-medium text-stone-700 ring-1 ring-stone-200 transition hover:ring-tienda">{{ $hija->nombre }}</a>
                @endforeach
            </div>
        @endif

        @if ($filtros !== [])
            {{-- Filtros por dato de producto. Un formulario GET normal; con JavaScript se aplica al elegir. --}}
            <form method="GET" action="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" data-filtros-especificacion
                class="mt-6 flex flex-wrap items-end gap-3 {{ $estilo === 'minimalista' ? 'justify-center' : '' }}">
                @foreach ($filtros as $filtro)
                    <div class="min-w-40">
                        <label for="filtro-{{ $filtro['id'] }}" class="text-xs font-semibold text-stone-600">{{ $filtro['nombre'] }}</label>
                        <select id="filtro-{{ $filtro['id'] }}" name="f[{{ $filtro['id'] }}]" class="entrada-tienda mt-1" data-filtro-auto>
                            <option value="">Todos</option>
                            @foreach ($filtro['valores'] as $opcion)
                                <option value="{{ $opcion['valor'] }}" @selected(($elegidos[$filtro['id']] ?? null) === $opcion['valor'])>{{ $opcion['etiqueta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <button type="submit" class="boton boton-tienda-contorno h-10" data-filtro-boton>Filtrar</button>
                @if ($elegidos !== [])
                    <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="h-10 content-center text-sm font-medium text-tienda-tinta underline-offset-2 hover:underline">Quitar filtros</a>
                @endif
            </form>
        @endif

        @if ($productos->isEmpty() && $elegidos !== [])
            <x-estado-vacio class="mt-8" icono="etiqueta" titulo="Ningún producto coincide con esos filtros">
                <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="boton boton-tienda">Quitar filtros</a>
            </x-estado-vacio>
        @elseif ($productos->isEmpty())
            <x-estado-vacio class="mt-8" icono="etiqueta" titulo="Aún no hay productos en esta categoría">
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda">Volver al inicio</a>
            </x-estado-vacio>
        @else
            <x-vitrina.rejilla :productos="$productos" :estilo="$estilo" class="mt-8" />
            {{ $productos->links('vitrina.partials.paginacion') }}
        @endif
    </div>
</x-layouts.vitrina>
