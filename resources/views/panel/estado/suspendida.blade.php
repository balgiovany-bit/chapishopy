<x-layouts.base titulo="Tienda suspendida" modulo="autenticacion" class="bg-stone-50">
    <main id="contenido" class="grid min-h-screen place-items-center px-6">
        <div class="tarjeta w-full max-w-lg p-8 text-center animate-aparecer">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-100"><x-icono nombre="pausa" clase="size-7" /></span>
            <h1 class="mt-6 text-xl font-bold text-stone-900">{{ $tienda->nombre }} está suspendida</h1>
            <p class="mt-2 text-sm leading-relaxed text-stone-600">Mientras dure la suspensión no se puede operar el panel. Comuníquese con soporte para conocer el motivo y cómo reactivarla.</p>
            <form method="POST" action="{{ route('panel.salir') }}" class="mt-8">
                @csrf
                <x-boton variante="secundario" icono="salir">Cerrar sesión</x-boton>
            </form>
        </div>
    </main>
</x-layouts.base>
