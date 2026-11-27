@props(['productos', 'estilo' => 'clasica'])
@php
    // Clases completas escritas aquí para que Tailwind las genere; la elección sale de la lista blanca.
    $columnas = $tema->personalizacion->columnas === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4';
@endphp
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 sm:grid-cols-3 '.$columnas.' '.match ($estilo) {
    'moderna' => 'gap-5 sm:gap-6',
    'minimalista' => 'gap-x-5 gap-y-12 sm:gap-x-8',
    default => 'gap-4 sm:gap-6',
}]) }}>
    @foreach ($productos as $producto)
        <x-vitrina.tarjeta-producto :producto="$producto" :estilo="$estilo" />
    @endforeach
</div>
