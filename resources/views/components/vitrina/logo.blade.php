@props(['tienda', 'tema', 'claro' => false, 'grande' => false])
{{-- Logo de la tienda o, sin logo, su inicial y su nombre. --}}
<a href="{{ route('vitrina.portada') }}" {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-3']) }} aria-label="{{ $tienda->nombre }}, inicio">
    @if ($tema->logo)
        <img src="{{ app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class)->url($tema->logo, $tema->personalizacion->anchoLogo()) }}" alt="{{ $tienda->nombre }}"
            data-logo-tamano="{{ $tema->personalizacion->logoTamano }}" data-logo-forma="{{ $tema->personalizacion->logoForma }}"
            class="{{ $tema->personalizacion->claseLogo($grande) }}" decoding="async">
        @if ($tema->personalizacion->nombreConLogo)
            {{-- En el teléfono no cabe junto a los botones: ahí va solo el logo. --}}
            <span data-nombre-con-logo class="hidden truncate {{ $grande ? 'text-2xl' : 'text-lg' }} font-bold tracking-tight sm:block">{{ $tienda->nombre }}</span>
        @endif
    @else
        <span class="grid {{ $grande ? 'size-12 text-xl' : 'size-9 text-base' }} shrink-0 place-items-center rounded-xl font-bold {{ $claro ? 'bg-tienda-texto/15 text-tienda-texto ring-1 ring-tienda-texto/25' : 'bg-tienda text-tienda-texto' }}" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($tienda->nombre, 0, 1)) }}
        </span>
        <span class="truncate {{ $grande ? 'text-2xl' : 'text-lg' }} font-bold tracking-tight">{{ $tienda->nombre }}</span>
    @endif
</a>
