<h1 class="text-2xl font-bold tracking-tight">Arme su portada</h1>
<p class="mt-2 text-stone-600">Es lo primero que ve el comprador. Elija un diseño listo y escriba su mensaje; después puede cambiar cada sección en el editor de la tienda.</p>

<form method="POST" action="{{ route('panel.asistente.portada') }}" enctype="multipart/form-data" class="mt-6 space-y-6" data-envio-unico>
    @csrf
    <fieldset>
        <legend class="etiqueta">Diseño</legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-3">
            @foreach ($disenos as $clave => $diseno)
                <label class="group relative cursor-pointer">
                    <input type="radio" name="diseno" value="{{ $clave }}" class="peer sr-only" @checked(old('diseno', 'impacto') === $clave)>
                    <span class="block h-full rounded-xl bg-white p-4 ring-1 ring-stone-200 transition peer-checked:bg-marca-50 peer-checked:ring-2 peer-checked:ring-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-marca-500 group-hover:ring-stone-300">
                        <span class="block text-sm font-semibold text-stone-900">{{ $diseno['nombre'] }}</span>
                        <span class="mt-1 block text-xs text-stone-500">{{ $diseno['descripcion'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('diseno')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <x-campo nombre="titulo" etiqueta="Título grande" requerido maxlength="90" :valor="$tienda->nombre" ayuda="Por ejemplo: «Repuestos originales para su carro»." />
    <div>
        <label for="campo-subtitulo" class="etiqueta">Frase debajo del título <span class="font-normal text-stone-400">(opcional)</span></label>
        <textarea id="campo-subtitulo" name="subtitulo" rows="2" maxlength="240" class="entrada" placeholder="Envíos a todo Guatemala y pago contra entrega.">{{ old('subtitulo') }}</textarea>
        @error('subtitulo')<p class="error-campo">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="campo-imagen" class="etiqueta">Foto de fondo <span class="font-normal text-stone-400">(opcional)</span></label>
        <input id="campo-imagen" type="file" name="imagen" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-stone-100 file:px-4 file:py-2 file:text-sm file:font-semibold">
        <p class="ayuda">Horizontal y bien iluminada. Sin foto, la portada usa sus colores.</p>
        @error('imagen')<p class="error-campo">{{ $message }}</p>@enderror
    </div>

    @if ($hechos['portada'])
        <p class="rounded-lg bg-acento-50 px-4 py-3 text-sm text-stone-700 ring-1 ring-acento-200">Ya tiene una portada. Si guarda aquí, se reemplaza por el diseño elegido.</p>
    @endif

    <x-boton icono="flecha-derecha" data-texto-enviando="Guardando…">Guardar y seguir</x-boton>
</form>
