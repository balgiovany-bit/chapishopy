@props(['bloque', 'esquema' => null, 'espacio' => true, 'pegada' => false])
@php
    // Las clases salen de un match sobre la lista blanca de EsquemaBloques, nunca de la base.
    $esquema ??= $bloque->a('esquema') ?? 'claro';
    $colores = match ($esquema) {
        'blanco' => 'bg-white text-stone-900',
        'tenue' => 'bg-tienda/6 text-stone-900',
        'color' => 'bg-tienda text-tienda-texto',
        'acento' => 'bg-tienda-secundario text-tienda-secundario-texto',
        'oscuro' => 'bg-stone-950 text-white',
        default => 'text-stone-900',
    };
    // Textura y borde (estilos comunes): solo valores conocidos llegan al atributo.
    $textura = in_array($bloque->a('textura'), ['degradado', 'resplandor', 'puntos', 'rayas'], true) ? $bloque->a('textura') : null;
    $forma = in_array($bloque->a('forma'), ['onda', 'curva', 'diagonal', 'recuadro'], true) ? $bloque->a('forma') : null;
@endphp
<section data-bloque="{{ $bloque->id }}" data-tipo="{{ $bloque->tipo }}" data-esquema="{{ $esquema }}" @if ($pegada) data-pegada @endif
    @if ($textura) data-textura="{{ $textura }}" @endif @if ($forma) data-forma="{{ $forma }}" @endif
    {{ $attributes->merge(['class' => 'relative '.$colores.($espacio ? ' py-14 sm:py-20' : '')]) }}>
    {{ $slot }}
</section>
