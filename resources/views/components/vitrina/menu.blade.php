@props(['menu', 'categorias', 'variante' => 'clasica', 'conInicio' => false, 'limite' => null, 'enLista' => false])
{{--
    Enlaces del menú de la vitrina. Si el dueño armó el suyo, esos; si no, las
    categorías, como siempre. El estilo sale de una lista blanca (MenuVitrina);
    con «simple» cada plantilla conserva el suyo. Los textos van escapados.
--}}
@php
    $propio = (bool) ($menu['propio'] ?? false);
    // Las categorías llevan sus subcategorías: se despliegan en la computadora y van con sangría en el menú del teléfono.
    $enlaces = $propio
        ? collect($menu['elementos'])
        : $categorias->map(fn ($categoria) => [
            'texto' => $categoria->nombre,
            'url' => route('vitrina.categoria', ['categoria' => $categoria->slug]),
            'externo' => false,
            'hijas' => $categoria->hijas->map(fn ($hija) => ['texto' => $hija->nombre, 'url' => route('vitrina.categoria', ['categoria' => $hija->slug])])->all(),
        ]);
    if (! $propio && $conInicio && $enlaces->isNotEmpty()) {
        $enlaces->prepend(['texto' => 'Inicio', 'url' => route('vitrina.portada'), 'externo' => false]);
    }
    if ($limite !== null) {
        $enlaces = $enlaces->take($limite);
    }
    // Enlaces que agrega la vitrina (Ubicaciones): siempre al final y fuera del límite.
    $enlaces = $enlaces->concat($menu['extras'] ?? []);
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
    @php($hijas = $enlace['hijas'] ?? [])
    @if ($enLista)<li>@endif
    @if ($hijas !== [] && $variante === 'desplegable')
        <a href="{{ $enlace['url'] }}" @class([$base, $activo => $enlace['url'] === request()->url()])>{{ $enlace['texto'] }}</a>
        @foreach ($hijas as $hija)
            <a href="{{ $hija['url'] }}" data-subcategoria-movil class="block py-2 pr-4 pl-8 text-sm text-stone-600 hover:bg-stone-50">{{ $hija['texto'] }}</a>
        @endforeach
    @elseif ($hijas !== [])
        {{-- Computadora: se despliega al pulsar (sin JavaScript también). En el teléfono las plantillas usan menu-movil; el enlace md:hidden queda para un menú en fila angosta. --}}
        <details class="relative hidden md:block" data-submenu>
            <summary @class([str_replace('block ', '', $base), 'inline-flex cursor-pointer list-none items-center gap-1 [&::-webkit-details-marker]:hidden', $activo => $enlace['url'] === request()->url()])>
                {{ $enlace['texto'] }} <x-icono nombre="chevron-abajo" clase="size-3.5" />
            </summary>
            <div class="absolute top-full left-0 z-40 mt-1 min-w-52 rounded-xl bg-white py-2 text-sm font-medium tracking-normal text-stone-700 normal-case shadow-elevada ring-1 ring-stone-900/5">
                <a href="{{ $enlace['url'] }}" class="block px-4 py-2 font-semibold whitespace-nowrap text-stone-900 hover:bg-stone-50">Todo en {{ $enlace['texto'] }}</a>
                @foreach ($hijas as $hija)
                    <a href="{{ $hija['url'] }}" @class(['block px-4 py-2 whitespace-nowrap hover:bg-stone-50', 'text-tienda-tinta' => $hija['url'] === request()->url()])>{{ $hija['texto'] }}</a>
                @endforeach
            </div>
        </details>
        <a href="{{ $enlace['url'] }}" @class([$base, 'md:hidden', $activo => $enlace['url'] === request()->url()])>{{ $enlace['texto'] }}</a>
    @else
        <a href="{{ $enlace['url'] }}" @class([$base, $activo => $enlace['url'] === request()->url()])
            @if ($enlace['externo']) target="_blank" rel="noopener noreferrer" @endif>{{ $enlace['texto'] }}</a>
    @endif
    @if ($enLista)</li>@endif
@endforeach
