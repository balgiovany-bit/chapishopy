@php
    $alto = match ($b->a('altura')) {
        'chico' => 'h-6 sm:h-8',
        'grande' => 'h-20 sm:h-32',
        default => 'h-12 sm:h-16',
    };
@endphp
<x-vitrina.seccion :bloque="$b" esquema="claro" :espacio="false" aria-hidden="true">
    <div class="mx-auto flex max-w-7xl items-center px-5 sm:px-8 {{ $alto }}">
        @if ($b->a('linea'))
            <hr class="w-full border-stone-200">
        @endif
    </div>
</x-vitrina.seccion>
