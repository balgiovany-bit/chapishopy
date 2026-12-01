@props(['menu', 'categorias', 'variante' => 'clasica', 'conInicio' => false, 'limite' => null, 'enLista' => false])
{{--
    Enlaces del menú de la vitrina. Si el dueño armó el suyo, esos; si no, las
    categorías, como siempre. El estilo sale de una lista blanca (MenuVitrina);
    con «simple» cada plantilla conserva el suyo. Los textos van escapados.
--}}
@php
    $propio = (bool) ($menu['propio'] ?? false);
    $enlaces = $propio
        ? collect($menu['elementos'])
        : $categorias->map(fn ($categoria) => ['texto' => $categoria->nombre, 'url' => route('vitrina.categoria', ['categoria' => $categoria->slug]), 'externo' => false]);
    if (! $propio && $conInicio && $enlaces->isNotEmpty()) {
        $enlaces->prepend(['texto' => 'Inicio', 'url' => route('vitrina.portada'), 'externo' => false]);
    }
    if ($limite !== null) {
        $enlaces = $enlaces->take($limite);
    }
    $estilo = $variante === 'desplegable' ? 'simple' : ($menu['estilo'] ?? 'simple');
    $base = match ($estilo) {
        'pildora' => 'inline-block rounded-full px-4 py-1.5 whitespace-nowrap ring-1 ring-current/25 transition hover:bg-current/10',
        'subrayado' => 'inline-block px-2 py-2 whitespace-nowrap decoration-2 underline-offset-8 transition hover:underline',
        'mayusculas' => 'inline-block px-3 py-2 text-[11px] font-semibold tracking-[0.2em] whitespace-nowrap uppercase transition hover:opacity-70',
        default => match ($variante) {
            'moderna' => 'rounded-full px-3.5 py-2 transition hover:bg-tienda-texto/15',
            'minimalista' => 'whitespace-nowrap pb-1 transition hover:text-stone-900',
            'desplegable' => 'block px-4 py-2.5 text-sm font-medium hover:bg-stone-50',
            default => 'block rounded-lg px-3 py-2 whitespace-nowrap hover:bg-stone-100 hover:text-stone-900',
        },
    };
    $activo = match ($estilo) {
        'pildora' => 'bg-current/10',
        'subrayado' => 'underline',
        'mayusculas' => 'opacity-100 underline decoration-1 underline-offset-8',
        default => match ($variante) {
            'moderna' => 'bg-tienda-texto/15',
            'minimalista' => 'border-b border-tienda text-stone-900',
            default => 'text-tienda-tinta',
        },
    };
@endphp
@foreach ($enlaces as $enlace)
    @if ($enLista)<li>@endif
    <a href="{{ $enlace['url'] }}" @class([$base, $activo => $enlace['url'] === request()->url()])
        @if ($enlace['externo']) target="_blank" rel="noopener noreferrer" @endif>{{ $enlace['texto'] }}</a>
    @if ($enLista)</li>@endif
@endforeach
