<x-layouts.base titulo="Suscripción vencida" modulo="autenticacion" class="bg-stone-50">
    <main id="contenido" class="grid min-h-screen place-items-center px-6">
        <div class="tarjeta w-full max-w-lg p-8 text-center animate-aparecer">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-acento-50 text-acento-600 ring-1 ring-acento-100"><x-icono nombre="reloj" clase="size-7" /></span>
            <h1 class="mt-6 text-xl font-bold text-stone-900">La suscripción de {{ $tienda->nombre }} no está vigente</h1>
            <p class="mt-2 text-sm leading-relaxed text-stone-600">
                @if ($suscripcion?->vence_en)
                    Venció el <x-fecha :valor="$suscripcion->vence_en" formato="j \d\e F \d\e Y" />.
                @endif
                Sus datos se conservan intactos. Renueve su plan para volver a operar.
            </p>
            <form method="POST" action="{{ route('panel.salir') }}" class="mt-8">
                @csrf
                <x-boton variante="secundario" icono="salir">Cerrar sesión</x-boton>
            </form>
        </div>
    </main>
</x-layouts.base>
