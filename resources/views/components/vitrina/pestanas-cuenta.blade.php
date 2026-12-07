@props(['secciones', 'activa' => 'pedidos', 'enPagina' => false])
{{--
    Barra de «Mi cuenta» y «Mis favoritos». En la cuenta, cada pestaña es un
    ancla a su sección; con JavaScript (vitrina.js, iniciarPestanasCuenta) se ve
    una sección a la vez y la activa queda marcada. Sin JavaScript se ve todo.
--}}
@php
    $cuenta = route('vitrina.cuenta.show');
    $clase = 'pestana-cuenta -mb-px flex items-center gap-1.5 border-b-2 border-transparent px-3 py-2.5 whitespace-nowrap text-stone-600 transition hover:border-stone-300 hover:text-stone-900';
@endphp
<nav {{ $attributes->merge(['class' => 'mt-6 overflow-x-auto']) }} aria-label="Secciones de mi cuenta" data-pestanas-cuenta>
    <ul class="flex gap-1 border-b border-stone-200 text-sm font-medium">
        @foreach ($secciones as $ancla => $etiqueta)
            <li><a href="{{ $enPagina ? '#'.$ancla : $cuenta.'#'.$ancla }}" data-pestana="{{ $ancla }}"@if ($activa === $ancla) aria-current="page"@endif class="{{ $clase }}">{{ $etiqueta }}</a></li>
        @endforeach
        <li><a href="{{ route('vitrina.cuenta.favoritos') }}" data-pestana="favoritos"@if ($activa === 'favoritos') aria-current="page"@endif class="{{ $clase }}"><x-icono nombre="corazon" clase="size-4" /> Mis favoritos</a></li>
    </ul>
</nav>
