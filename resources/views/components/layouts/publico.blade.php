@props(['titulo' => null, 'descripcion' => null])
<x-layouts.base :titulo="$titulo" modulo="inicio" indexable :descripcion="$descripcion" class="bg-stone-50">
    <header data-encabezado-flotante class="fixed inset-x-0 top-0 z-30 transition duration-200">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-8">
            <a href="{{ route('inicio') }}" aria-label="{{ config('app.name') }}, inicio"><x-marca grande /></a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-stone-600 md:flex" aria-label="Secciones">
                <a href="{{ route('inicio') }}#funciones" class="hover:text-stone-900">Funciones</a>
                <a href="{{ route('inicio') }}#como-funciona" class="hover:text-stone-900">Cómo funciona</a>
                <a href="{{ route('inicio') }}#planes" class="hover:text-stone-900">Planes</a>
                <a href="{{ route('directorio') }}" class="hover:text-stone-900">Tiendas</a>
            </nav>
            <div class="flex items-center gap-2">
                <x-boton variante="fantasma" :href="route('panel.ingresar')" class="hidden sm:inline-flex">Ingresar</x-boton>
                <x-boton :href="route('registro.create')">Crear mi tienda</x-boton>
            </div>
        </div>
    </header>

    <main id="contenido">{{ $slot }}</main>

    <footer class="border-t border-stone-200 bg-white">
        <div class="franja-tejida h-1.5" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:px-8 md:grid-cols-[1.5fr_1fr_1fr]">
            <div>
                <x-marca />
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-stone-500">Comercio electrónico para negocios de Guatemala: catálogo, inventario, cobros y factura electrónica en un solo lugar.</p>
            </div>
            <div>
                <p class="text-sm font-semibold text-stone-900">Producto</p>
                <ul class="mt-3 space-y-2 text-sm text-stone-500">
                    <li><a href="{{ route('inicio') }}#funciones" class="hover:text-stone-900">Funciones</a></li>
                    <li><a href="{{ route('inicio') }}#planes" class="hover:text-stone-900">Planes</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-stone-900">Cuenta</p>
                <ul class="mt-3 space-y-2 text-sm text-stone-500">
                    <li><a href="{{ route('panel.ingresar') }}" class="hover:text-stone-900">Ingresar al panel</a></li>
                    <li><a href="{{ route('registro.create') }}" class="hover:text-stone-900">Crear una tienda</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-stone-100">
            <p class="mx-auto max-w-7xl px-5 py-6 text-xs text-stone-400 sm:px-8">© {{ now()->year }} {{ config('app.name') }} · {{ config('plataforma.lema') }}. Precios en quetzales, IVA incluido.</p>
        </div>
    </footer>
</x-layouts.base>
