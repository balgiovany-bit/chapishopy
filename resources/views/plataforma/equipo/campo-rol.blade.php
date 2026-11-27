{{-- Selector de rol del equipo. $actual es el valor elegido. --}}
<fieldset>
    <legend class="etiqueta">Rol</legend>
    <div class="mt-2 grid gap-3 sm:grid-cols-3">
        @foreach ($roles as $rol)
            <label class="group cursor-pointer">
                <input type="radio" name="rol" value="{{ $rol->value }}" class="peer sr-only" @checked($actual === $rol->value)>
                <span class="block h-full rounded-xl bg-white p-3.5 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                    <span class="block text-sm font-semibold text-stone-900">{{ $rol->etiqueta() }}</span>
                    <span class="mt-1 block text-xs leading-snug text-stone-500">{{ $rol->descripcion() }}</span>
                </span>
            </label>
        @endforeach
    </div>
    @error('rol')<p class="error-campo">{{ $message }}</p>@enderror
</fieldset>
