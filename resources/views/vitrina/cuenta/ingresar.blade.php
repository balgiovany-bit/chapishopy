<x-layouts.vitrina titulo="Ingresar">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Ingresar a su cuenta</h1>
        <p class="mt-2 text-sm text-stone-600">Vea sus pedidos y sus facturas en esta tienda.</p>

        <form method="POST" action="{{ route('vitrina.cuenta.ingresar.store') }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200" data-envio-unico>
            @csrf
            <x-vitrina.boton-google />
            <x-campo nombre="email" etiqueta="Correo" tipo="email" requerido autocomplete="email" />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="current-password" />
            <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Ingresando…">Ingresar</button>
            <p class="text-center text-sm"><a href="{{ route('vitrina.cuenta.recuperar') }}" class="text-stone-600 underline-offset-2 hover:underline">¿Olvidó su contraseña?</a></p>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">
            ¿No tiene cuenta? <a href="{{ route('vitrina.cuenta.registro') }}" class="font-semibold text-tienda-tinta underline-offset-2 hover:underline">Créela aquí</a>.
            Si ya compró en esta tienda, regístrese con el mismo correo y le enviaremos un enlace para activarla.
        </p>
    </div>
</x-layouts.vitrina>
