@php
    $paletaActual = collect($paletas)->search(fn (array $p) => strtoupper($p[1]) === strtoupper((string) $actual->color_primario));
@endphp
{{-- Colores de las muestras: valores fijos de TemaVitrina::PALETAS, en un <style> con nonce (la CSP no admite style=""). --}}
<style nonce="{{ Vite::cspNonce() }}">
    @foreach ($paletas as $i => [, $principal, $acento])
        .muestra-{{ $i }}-a { background: {{ $principal }}; } .muestra-{{ $i }}-b { background: {{ $acento }}; }
    @endforeach
</style>

<h1 class="text-2xl font-bold tracking-tight">Elija el estilo de su tienda</h1>
<p class="mt-2 text-stone-600">La forma, los colores y su logo. Todo se puede cambiar después en el «Editor de la tienda».</p>

<form method="POST" action="{{ route('panel.asistente.estilo') }}" enctype="multipart/form-data" class="mt-6 space-y-8" data-envio-unico>
    @csrf
    <fieldset>
        <legend class="etiqueta">Forma de la tienda</legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-3">
            @foreach ($plantillas as $plantilla)
                <label class="group relative cursor-pointer">
                    <input type="radio" name="plantilla" value="{{ $plantilla->value }}" class="peer sr-only" @checked(old('plantilla', $actual->plantilla?->value ?? 'clasica') === $plantilla->value)>
                    <span class="block h-full rounded-xl bg-white p-4 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                        <span class="block text-sm font-semibold text-stone-900">{{ $plantilla->etiqueta() }}</span>
                        <span class="mt-1 block text-xs text-stone-500">{{ $plantilla->descripcion() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('plantilla')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <fieldset>
        <legend class="etiqueta">Colores</legend>
        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($paletas as $i => [$nombre])
                <label class="group relative cursor-pointer">
                    <input type="radio" name="paleta" value="{{ $i }}" class="peer sr-only" @checked((string) old('paleta', $paletaActual === false ? 0 : $paletaActual) === (string) $i)>
                    <span class="block rounded-xl bg-white p-3 ring-1 ring-stone-200 transition peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                        <span class="flex h-10 overflow-hidden rounded-lg" aria-hidden="true">
                            <span class="muestra-{{ $i }}-a w-2/3"></span><span class="muestra-{{ $i }}-b w-1/3"></span>
                        </span>
                        <span class="mt-2 block text-xs font-medium text-stone-700">{{ $nombre }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('paleta')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <div>
        <label for="campo-logo" class="etiqueta">Logo <span class="font-normal text-stone-400">(opcional)</span></label>
        <input id="campo-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-editor-logo data-aviso-logo="aviso-logo" class="mt-1.5 block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-stone-100 file:px-4 file:py-2 file:text-sm file:font-semibold">
        <p id="aviso-logo" hidden class="error-campo" role="alert"></p>
        <p class="ayuda">JPG, PNG o WebP. Al elegirlo puede quitarle los márgenes y encuadrarlo. Si no tiene logo, la tienda muestra su nombre.</p>
        @error('logo')<p class="error-campo">{{ $message }}</p>@enderror
    </div>

    <x-boton icono="flecha-derecha" data-texto-enviando="Guardando…">Guardar y seguir</x-boton>
</form>

<x-editor-logo />
