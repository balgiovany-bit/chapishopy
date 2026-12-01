@php
    $estilo = $tema->plantilla->value;
    $titulo = $ofertas ? 'Ofertas' : 'Todos los productos';
@endphp
<x-layouts.vitrina :titulo="$titulo" :descripcion="$titulo.' en '.$tiendaPublica->nombre" :canonica="route('vitrina.catalogo', $ofertas ? ['ofertas' => 1] : [])">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('vitrina.portada') }}" class="hover:text-stone-900">Inicio</a></li>
                <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                <li class="font-medium text-stone-800" aria-current="page">{{ $titulo }}</li>
            </ol>
        </nav>

        <header class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-titulos text-4xl font-semibold tracking-tight text-stone-900 sm:text-5xl">{{ $titulo }}</h1>
                <p class="mt-2 text-sm text-stone-500">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</p>
            </div>
            <form method="GET" action="{{ route('vitrina.catalogo') }}" class="flex flex-wrap items-center gap-3">
                @if ($ofertas)
                    <input type="hidden" name="ofertas" value="1">
                @endif
                <label for="orden-catalogo" class="text-sm font-medium text-stone-600">Ordenar por</label>
                <select id="orden-catalogo" name="orden" class="entrada-tienda w-auto py-2 pr-9" data-enviar-al-cambiar>
                    @foreach (App\Servicios\Vitrina\CatalogoVitrina::ORDENES as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($orden === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="boton boton-tienda px-4 py-2 text-sm">Aplicar</button></noscript>
            </form>
        </header>

        <div class="mt-6 flex gap-2" role="navigation" aria-label="Filtro">
            <a href="{{ route('vitrina.catalogo', ['orden' => $orden]) }}" @if (! $ofertas) aria-current="page" @endif
                class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-stone-200 transition hover:ring-tienda aria-[current=page]:bg-stone-900 aria-[current=page]:text-white aria-[current=page]:ring-stone-900">Todo</a>
            <a href="{{ route('vitrina.catalogo', ['orden' => $orden, 'ofertas' => 1]) }}" @if ($ofertas) aria-current="page" @endif
                class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-stone-200 transition hover:ring-tienda aria-[current=page]:bg-stone-900 aria-[current=page]:text-white aria-[current=page]:ring-stone-900">En oferta</a>
        </div>

        @if ($productos->isEmpty())
            <x-estado-vacio class="mt-8" icono="etiqueta" :titulo="$ofertas ? 'Por ahora no hay ofertas' : 'Aún no hay productos'">
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda">Volver al inicio</a>
            </x-estado-vacio>
        @else
            <x-vitrina.rejilla :productos="$productos" :estilo="$estilo" class="mt-8" />
            {{ $productos->links('vitrina.partials.paginacion') }}
        @endif
    </div>
</x-layouts.vitrina>
