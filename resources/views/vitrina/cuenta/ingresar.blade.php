<x-layouts.vitrina titulo="Ingresar">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        @if ($paraComprar)
            <h1 class="text-2xl font-bold tracking-tight text-stone-900">Ingrese para terminar su compra</h1>
            <p class="mt-2 text-sm text-stone-600">Su carrito lo espera. Con su cuenta verá sus pedidos y facturas cuando vuelva, y podrá recibir las ofertas de la tienda.</p>
        @else
            <h1 class="text-2xl font-bold tracking-tight text-stone-900">Ingresar a su cuenta</h1>
            <p class="mt-2 text-sm text-stone-600">Vea sus pedidos y sus facturas en esta tienda.</p>
        @endif
        <x-recorrido-boton texto="¿Cómo funciona?" class="mt-2 -ml-2" />

        <form method="POST" action="{{ route('vitrina.cuenta.ingresar.store') }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200" data-envio-unico
            data-guia="1" data-guia-titulo="Ya tengo cuenta"
            data-guia-texto="Ingrese con el correo y la contraseña que usó en esta tienda. Cada tienda tiene sus propias cuentas: la de otra tienda no sirve aquí. Si no la recuerda, use «¿Olvidó su contraseña?».">
            @csrf
            <x-vitrina.boton-google />
            <x-campo nombre="email" etiqueta="Correo" tipo="email" requerido autocomplete="email" />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="current-password" />
            <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Ingresando…">{{ $paraComprar ? 'Ingresar y seguir con la compra' : 'Ingresar' }}</button>
            <p class="text-center text-sm"><a href="{{ route('vitrina.cuenta.recuperar') }}" class="text-stone-600 underline-offset-2 hover:underline">¿Olvidó su contraseña?</a></p>
        </form>

        <div class="mt-6 rounded-caja bg-white p-6 text-center ring-1 ring-stone-200" data-guia="2" data-guia-titulo="Primera vez"
            data-guia-texto="Cree su cuenta en un minuto. Si ya compró aquí antes sin cuenta, regístrese con el mismo correo: le enviamos un enlace para activarla con sus pedidos.">
            <p class="text-sm font-semibold text-stone-900">¿Primera vez en esta tienda?</p>
            <p class="mt-1 text-sm text-stone-600">Cree su cuenta en un minuto{{ $paraComprar ? ' y vuelva directo a su compra' : '' }}.</p>
            <a href="{{ route('vitrina.cuenta.registro') }}" class="boton boton-tienda-contorno mt-4 w-full">Crear mi cuenta</a>
            <p class="mt-4 text-xs text-stone-500">Si ya compró aquí antes, regístrese con el mismo correo y le enviaremos un enlace para activarla.</p>
        </div>
    </div>
</x-layouts.vitrina>
