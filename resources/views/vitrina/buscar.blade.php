@php($estilo = $tema->plantilla->value)
<x-layouts.vitrina :titulo="$consulta !== '' ? 'Buscar «'.$consulta.'»' : 'Buscar'">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <header class="{{ $estilo === 'minimalista' ? 'text-center' : '' }}">
            <h1 class="{{ $estilo === 'minimalista' ? 'font-titulos text-3xl' : 'text-2xl font-bold tracking-tight sm:text-3xl' }} text-stone-900">
                @if ($consulta !== '')
                    Resultados para «{{ $consulta }}»
                @else
                    Buscar productos
                @endif
            </h1>
            @if ($terminosValidos)
                <p class="mt-1.5 text-sm text-stone-500">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto encontrado' : 'productos encontrados' }}</p>
            @endif
        </header>

        <x-vitrina.buscador id="buscar-pagina" class="mt-6 max-w-xl {{ $estilo === 'minimalista' ? 'mx-auto' : '' }}" />

        @if (! $terminosValidos)
            <x-estado-vacio class="mt-6" icono="lupa" titulo="Escriba lo que busca"
                descripcion="Use al menos una palabra de tres letras o más, por ejemplo «café» o «camisa»." />
        @elseif ($productos->isEmpty())
            <x-estado-vacio class="mt-6" icono="lupa" titulo="Sin resultados"
                descripcion="No encontramos productos con esas palabras. Pruebe con otras o revise las categorías.">
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda">Ver todo el catálogo</a>
            </x-estado-vacio>
        @else
            <x-vitrina.rejilla :productos="$productos" :estilo="$estilo" class="mt-8" />
            {{ $productos->links('vitrina.partials.paginacion') }}
        @endif
    </div>
</x-layouts.vitrina>
