<x-layouts.invitado :area="$area" titulo="Verificación en dos pasos" subtitulo="Abra su aplicación autenticadora y escriba el código de 6 dígitos.">
    <form method="POST" action="{{ route($area.'.desafio.store') }}" class="space-y-5" data-envio-unico>
        @csrf
        <div>
            <label for="codigo" class="etiqueta">Código de verificación</label>
            <input id="codigo" name="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required
                maxlength="11" data-codigo-verificacion data-envio-automatico="si" placeholder="000000"
                class="entrada text-center font-mono text-2xl tracking-[0.5em] {{ $errors->has('codigo') ? 'entrada-error' : '' }}"
                @error('codigo') aria-invalid="true" aria-describedby="codigo-error" @enderror>
            @error('codigo')
                <p id="codigo-error" class="error-campo">{{ $message }}</p>
            @enderror
        </div>

        <x-boton class="w-full" data-texto-enviando="Verificando…">Verificar</x-boton>
    </form>

    <div class="mt-8 rounded-xl bg-stone-50 p-4 text-sm text-stone-600 ring-1 ring-stone-200">
        <p class="font-semibold text-stone-800">¿No tiene su teléfono?</p>
        <p class="mt-1">Escriba en el mismo campo uno de sus códigos de recuperación (formato <span class="font-mono">XXXXX-XXXXX</span>). Cada código sirve una sola vez.</p>
    </div>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route($area.'.ingresar') }}" class="font-semibold text-stone-600 hover:text-stone-900">Volver al ingreso</a>
    </p>
</x-layouts.invitado>
