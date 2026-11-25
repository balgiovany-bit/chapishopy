@props(['titulo' => null, 'descripcion' => null, 'canonica' => null])
{{--
    Layout de la vitrina pública. La apariencia de la tienda entra solo de dos
    formas: variables CSS con valores ya validados (en un <style> con nonce) y
    una plantilla elegida por un enum. Nada que escriba el comercio se ejecuta.
    Las variables $categoriasNav, $paginasNav y $unidadesCarrito las agrega
    CompositorVitrina.
--}}
<x-layouts.base :titulo="$titulo" modulo="vitrina" indexable :descripcion="$descripcion ?? $tiendaPublica->nombre"
    :sufijo="$tiendaPublica->nombre" :color-tema="$tema->primario"
    data-plantilla="{{ $tema->plantilla->value }}" class="bg-white text-stone-900">
    <x-slot:cabeza>
        @if ($canonica)<link rel="canonical" href="{{ $canonica }}">@endif
        <meta property="og:site_name" content="{{ $tiendaPublica->nombre }}">
        <meta property="og:title" content="{{ $titulo ?? $tiendaPublica->nombre }}">
        <style nonce="{{ Vite::cspNonce() }}">:root { {{ $tema->declaracionesCss() }} }</style>
    </x-slot:cabeza>

    <x-dynamic-component :component="$tema->plantilla->componente()"
        :tienda="$tiendaPublica" :tema="$tema" :categorias="$categoriasNav" :paginas="$paginasNav" :unidades="$unidadesCarrito">
        <x-alertas-sesion class="mx-auto mb-6 max-w-7xl px-5 sm:px-8" />
        {{ $slot }}
    </x-dynamic-component>

    {{-- Aviso flotante del carrito (lo usa vitrina.js al agregar sin recargar). --}}
    <div data-aviso-carrito hidden role="status" aria-live="polite"
        class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-md items-center justify-between gap-4 rounded-2xl bg-stone-950 px-5 py-4 text-sm text-white shadow-elevada animate-aparecer sm:inset-x-auto sm:right-6 sm:bottom-6">
        <span class="flex items-center gap-2">
            <x-icono nombre="check-circulo" clase="size-5 shrink-0 text-tienda-secundario" />
            <span data-aviso-carrito-texto>Producto agregado al carrito.</span>
        </span>
        <a href="{{ route('vitrina.carrito.show') }}" class="shrink-0 font-semibold underline-offset-4 hover:underline">Ver carrito</a>
    </div>
</x-layouts.base>
