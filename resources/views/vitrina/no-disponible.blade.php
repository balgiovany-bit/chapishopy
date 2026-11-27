<x-layouts.base :titulo="$tienda->nombre" modulo="inicio" class="bg-stone-50">
    <main id="contenido" class="grid min-h-screen place-items-center px-6">
        <div class="w-full max-w-md text-center animate-aparecer">
            <span class="mx-auto grid size-14 place-items-center rounded-caja bg-white text-stone-500 ring-1 ring-stone-200 shadow-suave">
                <x-icono nombre="tienda" clase="size-7" />
            </span>
            <h1 class="mt-6 text-2xl font-bold tracking-tight text-stone-900">{{ $tienda->nombre }}</h1>
            <p class="mt-3 text-base leading-relaxed text-stone-600">Esta tienda no está disponible por el momento. Si tiene un pedido en curso, su información y su factura se conservan.</p>
            <p class="mt-10 text-xs text-stone-400">Con tecnología de {{ config('app.name') }}</p>
        </div>
    </main>
</x-layouts.base>
