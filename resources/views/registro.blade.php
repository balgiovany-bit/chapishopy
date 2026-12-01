<x-layouts.invitado titulo="Cree su tienda" subtitulo="Toma dos minutos. Después le pediremos activar la verificación en dos pasos.">
    <form method="POST" action="{{ route('registro.store') }}" class="space-y-5" data-envio-unico novalidate>
        @csrf
        <fieldset class="space-y-5">
            <legend class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Su comercio</legend>
            <x-campo nombre="nombre_tienda" id="nombre_tienda" etiqueta="Nombre de la tienda" requerido maxlength="120" autofocus placeholder="Café Antigua" />
            <div>
                <x-campo nombre="slug" etiqueta="Enlace de su tienda" requerido maxlength="60" data-slug-origen="nombre_tienda" autocomplete="off"
                    ayuda="Se llena solo con el nombre. Es la parte final de la dirección web que compartirá con sus clientes." />
                <p class="ayuda">Su tienda quedará en <span class="font-mono font-semibold break-all text-stone-700">{{ url('/tienda') }}/<span data-slug-vista>su-tienda</span></span></p>
            </div>
            <fieldset>
                <legend class="etiqueta">¿Qué vende su tienda? <span class="text-red-600">*</span></legend>
                <p class="ayuda mt-0 mb-3">Con esto le preparamos los datos que piden sus productos. Podrá cambiarlo después.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($rubros as $rubro)
                        <label class="group relative cursor-pointer">
                            <input type="radio" name="rubro" value="{{ $rubro->value }}" class="peer sr-only" @checked(old('rubro') === $rubro->value) required>
                            <span class="block h-full rounded-xl bg-white p-3 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                                <span class="block text-sm font-semibold text-stone-900">{{ $rubro->etiqueta() }}</span>
                                <span class="mt-0.5 block text-xs text-stone-500">{{ ucfirst($rubro->ejemplo()) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('rubro')<p class="error-campo">{{ $message }}</p>@enderror
            </fieldset>
        </fieldset>

        <fieldset class="space-y-5 border-t border-stone-100 pt-5">
            <legend class="pt-5 text-xs font-semibold tracking-wider text-stone-400 uppercase">Su cuenta</legend>
            <x-campo nombre="nombre_dueno" etiqueta="Su nombre" requerido maxlength="120" autocomplete="name" />
            <x-campo nombre="email_dueno" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="email" />
            <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" autocomplete="tel" placeholder="5555 5555" />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="new-password" ayuda="Al menos 10 caracteres, con mayúsculas, minúsculas y números." />
            <x-campo nombre="password_confirmation" etiqueta="Confirme la contraseña" tipo="password" requerido autocomplete="new-password" />
        </fieldset>

        <div>
            <label class="flex items-start gap-3 text-sm text-stone-600">
                <input type="checkbox" name="terminos" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('terminos')) required>
                <span>Acepto las condiciones del servicio y el tratamiento de mis datos para operar la tienda.</span>
            </label>
            @error('terminos')<p class="error-campo">{{ $message }}</p>@enderror
        </div>

        <x-boton class="w-full" data-texto-enviando="Creando su tienda…">Crear mi tienda</x-boton>
    </form>

    <p class="mt-8 text-center text-sm text-stone-600">
        ¿Ya tiene una tienda?
        <a href="{{ route('panel.ingresar') }}" class="font-semibold text-marca-700 hover:text-marca-800">Ingrese a su panel</a>
    </p>
</x-layouts.invitado>
