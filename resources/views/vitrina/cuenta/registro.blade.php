<x-layouts.vitrina titulo="Crear cuenta">
    <div class="mx-auto max-w-md px-5 sm:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Crear su cuenta</h1>
        <p class="mt-2 text-sm text-stone-600">
            La cuenta es de esta tienda.
            {{ $paraComprar ? 'Al crearla vuelve a su compra con el carrito como lo dejó.' : 'Con ella ve sus pedidos y facturas cuando vuelva.' }}
            Le enviaremos un correo para confirmar su dirección.
        </p>
        <x-recorrido-boton texto="¿Cómo funciona?" class="mt-2 -ml-2" />

        <form method="POST" action="{{ route('vitrina.cuenta.registro.store') }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200" data-envio-unico>
            @csrf
            <x-vitrina.boton-google />
            <x-campo nombre="nombre" etiqueta="Nombre completo" requerido autocomplete="name" maxlength="120" />
            <x-campo nombre="email" etiqueta="Correo" tipo="email" requerido autocomplete="email" />
            <div class="space-y-5" data-guia="1" data-guia-titulo="Su contraseña"
                data-guia-texto="Use al menos 10 caracteres, con letras y números, y escríbala igual dos veces. Con «Mostrar» puede revisar lo que escribió.">
                <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="new-password" ayuda="Al menos 10 caracteres, con letras y números." />
                <x-campo nombre="password_confirmation" etiqueta="Confirme la contraseña" tipo="password" requerido autocomplete="new-password" />
            </div>
            <label class="flex items-start gap-2.5 text-sm text-stone-700">
                <input type="hidden" name="acepta_marketing" value="0">
                <input type="checkbox" name="acepta_marketing" value="1" class="mt-0.5 accent-(--color-tienda)" @checked(old('acepta_marketing') === '1')>
                Quiero recibir por correo las ofertas, descuentos y novedades de la tienda. Puedo dejar de recibirlos cuando quiera desde mi cuenta.
            </label>
            <button type="submit" class="boton boton-tienda w-full" data-texto-enviando="Creando…" data-guia="2"
                data-guia-texto="Al crearla le enviamos un correo para confirmar su dirección. Ábralo y toque el enlace: sin confirmar el correo no podrá volver a entrar otro día.">{{ $paraComprar ? 'Crear cuenta y seguir con la compra' : 'Crear cuenta' }}</button>
        </form>

        <p class="mt-6 text-center text-sm text-stone-600">¿Ya tiene cuenta? <a href="{{ route('vitrina.cuenta.ingresar') }}" class="font-semibold text-tienda-tinta underline-offset-2 hover:underline">Ingrese</a>.</p>
    </div>
</x-layouts.vitrina>
