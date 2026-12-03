@php($nueva = ! $campana->exists)
<x-layouts.panel :titulo="$nueva ? 'Nueva campaña' : 'Editar campaña'">
    <a href="{{ $nueva ? route('panel.campanas.index') : route('panel.campanas.show', $campana) }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> {{ $nueva ? 'Campañas' : 'Volver a la campaña' }}
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$nueva ? 'Nueva campaña' : 'Editar campaña'"
        descripcion="Texto sencillo: los renglones en blanco separan los párrafos. Antes de enviarla podrá mandarse una prueba." />

    @error('campana')<x-alerta tipo="error" class="mt-6">{{ $message }}</x-alerta>@enderror

    <form method="POST" action="{{ $nueva ? route('panel.campanas.store') : route('panel.campanas.update', $campana) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @unless ($nueva) @method('PUT') @endunless
        <div class="space-y-5 p-6">
            <x-campo nombre="asunto" etiqueta="Asunto del correo" :valor="$campana->asunto" requerido maxlength="150" placeholder="Llegó la nueva temporada"
                ayuda="Es lo primero que ve el comprador en su bandeja." />
            <x-campo nombre="titulo" etiqueta="Título" :valor="$campana->titulo" requerido maxlength="120" placeholder="Blusas y huipiles nuevos" />
            <div>
                <label for="campo-mensaje" class="etiqueta">Mensaje</label>
                <textarea id="campo-mensaje" name="mensaje" rows="8" maxlength="5000" required class="entrada mt-1.5">{{ old('mensaje', $campana->mensaje) }}</textarea>
                <p class="mt-1.5 text-xs text-stone-500">El correo empieza con «Hola, (nombre del comprador)». No hace falta saludar.</p>
                @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="boton_texto" etiqueta="Texto del botón" :valor="$campana->boton_texto" maxlength="40" ayuda="Vacío: el correo va sin botón." />
                <div>
                    <label for="campo-boton_destino" class="etiqueta">El botón lleva a</label>
                    <select id="campo-boton_destino" name="boton_destino" class="entrada mt-1.5" required>
                        @foreach (['portada' => 'La portada de la tienda', 'productos' => 'Todos los productos', 'categoria' => 'Una categoría'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected(old('boton_destino', $campana->boton_destino) === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('boton_destino')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="campo-categoria_id" class="etiqueta">Categoría <span class="font-normal text-stone-400">(si el botón lleva a una categoría)</span></label>
                <select id="campo-categoria_id" name="categoria_id" class="entrada mt-1.5">
                    <option value="">—</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected((int) old('categoria_id', $campana->categoria_id) === $categoria->id)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
                @error('categoria_id')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="$nueva ? route('panel.campanas.index') : route('panel.campanas.show', $campana)">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Guardar borrador</x-boton>
        </div>
    </form>
</x-layouts.panel>
