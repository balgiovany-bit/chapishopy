@props(['claro' => false])
{{-- Sin datos de la persona: las páginas públicas pueden quedar en caché. Sin sesión, la cuenta lleva a ingresar o registrarse. --}}
<a href="{{ route('vitrina.cuenta.show') }}" {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full p-2.5 transition '.($claro ? 'text-tienda-texto hover:bg-tienda-texto/15' : 'text-stone-700 hover:bg-stone-100')]) }}
    aria-label="Mi cuenta" title="Mi cuenta">
    <x-icono nombre="usuario" clase="size-6" />
</a>
