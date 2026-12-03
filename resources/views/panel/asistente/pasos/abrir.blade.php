@php
    // De lo que falta, a qué paso del recorrido lleva.
    $pasoDe = [
        'elegir el tipo de tienda' => 'tienda',
        'completar los datos fiscales y de contacto' => 'tienda',
        'crear al menos una categoría' => 'categoria',
        'publicar al menos un producto' => 'producto',
        'configurar envíos y cobros' => 'entrega',
    ];
@endphp
@if ($tienda->esPublica())
    <h1 class="text-2xl font-bold tracking-tight">¡Su tienda ya está abierta!</h1>
    <p class="mt-2 text-stone-600">Comparta su dirección con sus clientes:</p>
    <p class="mt-3 truncate rounded-lg bg-stone-50 px-4 py-3 font-mono text-sm ring-1 ring-stone-200">{{ $urlVitrina }}</p>
    <div class="mt-6 flex flex-wrap gap-3">
        <x-boton icono="flecha-externa" :href="$urlVitrina" target="_blank" rel="noopener">Ver mi tienda</x-boton>
        <x-boton variante="secundario" :href="route('panel.inicio')">Ir al panel</x-boton>
    </div>
@elseif ($faltan !== [])
    <h1 class="text-2xl font-bold tracking-tight">Ya casi</h1>
    <p class="mt-2 text-stone-600">Antes de abrir falta:</p>
    <ul class="mt-4 space-y-2">
        @foreach ($faltan as $falta)
            <li class="flex items-center justify-between gap-3 rounded-lg bg-acento-50 px-4 py-3 text-sm ring-1 ring-acento-200">
                <span>{{ ucfirst($falta) }}</span>
                @isset($pasoDe[$falta])
                    <a href="{{ route('panel.asistente.mostrar', $pasoDe[$falta]) }}" class="font-semibold text-marca-700 hover:underline">Hacerlo</a>
                @endisset
            </li>
        @endforeach
    </ul>
@else
    <h1 class="text-2xl font-bold tracking-tight">Todo listo para abrir</h1>
    <p class="mt-2 text-stone-600">Revise cómo se ve y, cuando quiera, ábrala al público. Puede ocultarla de nuevo desde el panel si lo necesita.</p>
    <p class="mt-3 truncate rounded-lg bg-stone-50 px-4 py-3 font-mono text-sm ring-1 ring-stone-200">{{ $urlVitrina }}</p>
    <div class="mt-6 flex flex-wrap gap-3">
        <form method="POST" action="{{ route('panel.asistente.abrir') }}" data-envio-unico>
            @csrf
            <x-boton icono="reanudar" data-texto-enviando="Abriendo…">Abrir mi tienda al público</x-boton>
        </form>
        <x-boton variante="secundario" icono="capas" :href="route('panel.editor.edit')">Ver la vista previa en el editor</x-boton>
    </div>
@endif

<div class="mt-8 border-t border-stone-100 pt-6">
    <p class="text-sm font-semibold text-stone-900">Para seguir mejorando su tienda</p>
    <ul class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
        <li><a href="{{ route('panel.editor.edit') }}" class="text-marca-700 hover:underline">Editor de la tienda</a>: secciones, galerías y reseñas.</li>
        <li><a href="{{ route('panel.editor.edit', ['pestana' => 'menu']) }}" class="text-marca-700 hover:underline">Menú de la tienda</a>: enlaces y botón destacado, en el mismo editor.</li>
        <li><a href="{{ route('panel.paginas.index') }}" class="text-marca-700 hover:underline">Páginas</a>: quiénes son, envíos y devoluciones.</li>
        <li><a href="{{ route('panel.productos.index') }}" class="text-marca-700 hover:underline">Productos</a>: tallas, colores y más fotos.</li>
    </ul>
</div>
