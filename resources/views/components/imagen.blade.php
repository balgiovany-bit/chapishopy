@props(['publicId' => null, 'ancho' => 400, 'alt' => ''])
{{-- Imagen del CDN por su public_id. Sin imagen, un recuadro neutro. --}}
@if ($publicId)
    <img src="{{ app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class)->url($publicId, $ancho) }}" alt="{{ $alt }}" loading="lazy" decoding="async"
        {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'grid place-items-center bg-stone-100 text-stone-400']) }} aria-hidden="true">
        <x-icono nombre="cubo" clase="size-1/3 max-h-8 max-w-8" />
    </span>
@endif
