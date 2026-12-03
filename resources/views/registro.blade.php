@php
    // Cuatro pasos del mismo formulario. Sin JavaScript se ven todos; con él, uno a la vez.
    $pasos = [
        1 => ['titulo' => 'Su comercio', 'campos' => ['nombre_tienda', 'slug']],
        2 => ['titulo' => 'Qué vende', 'campos' => ['rubro']],
        3 => ['titulo' => 'Su cuenta', 'campos' => ['nombre_dueno', 'email_dueno', 'telefono']],
        4 => ['titulo' => 'Seguridad', 'campos' => ['password', 'password_confirmation', 'terminos']],
    ];
    $conError = fn (int $paso) => $errors->hasAny($pasos[$paso]['campos']);
@endphp
<x-layouts.invitado titulo="Cree su tienda" subtitulo="Cuatro pasos cortos. Después le pediremos activar la verificación en dos pasos.">
    <form method="POST" action="{{ route('registro.store') }}" class="space-y-6" data-envio-unico data-registro-pasos novalidate>
        @csrf

        {{-- Línea de progreso: la enciende el JavaScript. --}}
        <ol data-progreso hidden class="flex items-start" aria-label="Progreso del registro">
            @foreach ($pasos as $numero => $paso)
                <li data-progreso-paso="{{ $numero }}" class="group relative flex flex-1 flex-col items-center text-center">
                    @unless ($loop->first)
                        <span class="absolute top-4 right-1/2 -z-10 h-0.5 w-full bg-stone-200 transition-colors duration-300 group-data-[estado=hecho]:bg-marca-600 group-data-[estado=actual]:bg-marca-600" aria-hidden="true"></span>
                    @endunless
                    <span class="grid size-8 place-items-center rounded-full bg-white text-sm font-semibold text-stone-500 ring-2 ring-stone-200 transition duration-300 group-data-[estado=actual]:bg-marca-700 group-data-[estado=actual]:text-white group-data-[estado=actual]:ring-marca-700 group-data-[estado=hecho]:bg-marca-600 group-data-[estado=hecho]:text-white group-data-[estado=hecho]:ring-marca-600">
                        <span class="group-data-[estado=hecho]:hidden">{{ $numero }}</span>
                        <x-icono nombre="check" clase="hidden size-4 group-data-[estado=hecho]:block" />
                    </span>
                    <span class="mt-2 text-[11px] font-medium text-stone-500 group-data-[estado=actual]:text-stone-900">{{ $paso['titulo'] }}</span>
                </li>
            @endforeach
        </ol>
        <p data-progreso-texto hidden class="text-center text-xs text-stone-500" aria-live="polite"></p>

        <section data-paso="1"{{ $conError(1) ? ' data-paso-con-error' : '' }} class="space-y-5" aria-labelledby="paso-1">
            <h2 id="paso-1" class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Su comercio</h2>
            <x-campo nombre="nombre_tienda" id="nombre_tienda" etiqueta="Nombre de la tienda" requerido maxlength="120" autofocus placeholder="Café Antigua" />
            <div class="rounded-xl bg-stone-50 px-4 py-3 ring-1 ring-stone-200">
                <p class="text-sm font-medium text-stone-700">Enlace de su tienda</p>
                <p class="mt-1 font-mono text-sm font-semibold break-all text-stone-800">{{ url('/tienda') }}/<span data-slug-desde="nombre_tienda">su-tienda</span></p>
                <p class="ayuda mt-1.5">Sale solo del nombre (si ya existe, le agregamos un número). Con un plan de pago podrá elegir uno a su gusto.</p>
                @error('slug')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
        </section>

        <section data-paso="2"{{ $conError(2) ? ' data-paso-con-error' : '' }} class="space-y-3" aria-labelledby="paso-2">
            <h2 id="paso-2" class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Qué vende</h2>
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
                <p data-error-paso hidden class="error-campo">Elija qué vende su tienda.</p>
                @error('rubro')<p class="error-campo">{{ $message }}</p>@enderror
            </fieldset>
        </section>

        <section data-paso="3"{{ $conError(3) ? ' data-paso-con-error' : '' }} class="space-y-5" aria-labelledby="paso-3">
            <h2 id="paso-3" class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Su cuenta</h2>
            <x-campo nombre="nombre_dueno" etiqueta="Su nombre" requerido maxlength="120" autocomplete="name" />
            <x-campo nombre="email_dueno" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="email" ayuda="Con él entrará a su panel y le llegarán los avisos de pedidos." />
            <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" autocomplete="tel" placeholder="5555 5555" />
        </section>

        <section data-paso="4"{{ $conError(4) ? ' data-paso-con-error' : '' }} class="space-y-5" aria-labelledby="paso-4">
            <h2 id="paso-4" class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Seguridad</h2>
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" requerido autocomplete="new-password" minlength="10" ayuda="Al menos 10 caracteres, con mayúsculas, minúsculas y números." />
            <x-campo nombre="password_confirmation" etiqueta="Confirme la contraseña" tipo="password" requerido autocomplete="new-password" />
            <div>
                <label class="flex items-start gap-3 text-sm text-stone-600">
                    <input type="checkbox" name="terminos" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('terminos')) required>
                    <span>Acepto las condiciones del servicio y el tratamiento de mis datos para operar la tienda.</span>
                </label>
                @error('terminos')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- Botones de paso: los muestra el JavaScript. Sin él, solo se ve «Crear mi tienda». --}}
        <div class="flex items-center gap-3">
            <x-boton variante="secundario" tipo="button" data-paso-atras hidden>← Atrás</x-boton>
            <x-boton tipo="button" class="flex-1" data-paso-siguiente hidden>Siguiente →</x-boton>
            <x-boton class="flex-1" data-paso-final data-texto-enviando="Creando su tienda…">Crear mi tienda</x-boton>
        </div>
    </form>

    <p class="mt-8 text-center text-sm text-stone-600">
        ¿Ya tiene una tienda?
        <a href="{{ route('panel.ingresar') }}" class="font-semibold text-marca-700 hover:text-marca-800">Ingrese a su panel</a>
    </p>
</x-layouts.invitado>
