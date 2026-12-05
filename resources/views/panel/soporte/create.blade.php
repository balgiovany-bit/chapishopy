<x-layouts.panel titulo="Pedir ayuda">
    <a href="{{ route('panel.soporte.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Soporte y quejas
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Pedir ayuda" descripcion="Cuéntenos qué necesita. El equipo de {{ config('app.name') }} le responderá aquí mismo." />

    <form method="POST" action="{{ route('panel.soporte.store') }}" class="tarjeta mt-8 max-w-3xl space-y-5 p-6" data-envio-unico>
        @csrf
        <div>
            <label for="campo-categoria" class="etiqueta">Tema</label>
            <select id="campo-categoria" name="categoria" class="entrada" required>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->value }}" @selected(old('categoria', $categoriaElegida) === $categoria->value)>{{ $categoria->etiqueta() }}</option>
                @endforeach
            </select>
            @error('categoria')<p class="error-campo">{{ $message }}</p>@enderror
        </div>
        <x-campo nombre="asunto" etiqueta="Asunto" requerido maxlength="150" :valor="$asuntoElegido" />
        <div>
            <label for="campo-mensaje" class="etiqueta">Detalle</label>
            <textarea id="campo-mensaje" name="mensaje" rows="7" maxlength="5000" required class="entrada {{ $errors->has('mensaje') ? 'entrada-error' : '' }}"
                placeholder="Qué intentaba hacer, qué pasó y desde cuándo. Si hay un pedido o producto involucrado, indique su número.">{{ old('mensaje') }}</textarea>
            @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
        </div>
        <p class="text-xs text-stone-500">No escriba contraseñas ni llaves de pago: el equipo nunca se las pedirá.</p>
        <div class="flex justify-end"><x-boton data-texto-enviando="Enviando…">Enviar</x-boton></div>
    </form>
</x-layouts.panel>
