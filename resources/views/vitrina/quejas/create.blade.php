<x-layouts.vitrina titulo="Presentar una queja o sugerencia">
    <div class="mx-auto max-w-2xl px-5 sm:px-8">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">Queja o sugerencia</h1>
        <p class="mt-2 text-sm leading-relaxed text-stone-600">
            Cuéntenos qué pasó. La recibe {{ $tiendaPublica->nombre }} y también el equipo de {{ config('app.name') }}, que da seguimiento
            si hace falta. Al enviarla le mostraremos un enlace privado para ver las respuestas y contestar.
        </p>

        <form method="POST" action="{{ route('vitrina.quejas.store') }}" class="mt-8 space-y-5 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" data-envio-unico>
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <x-campo nombre="nombre" etiqueta="Su nombre" requerido maxlength="120" autocomplete="name" :valor="$cliente?->nombre" />
                <x-campo nombre="email" etiqueta="Su correo" tipo="email" requerido maxlength="255" autocomplete="email" :valor="$cliente?->email" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="campo-categoria" class="etiqueta">Tipo</label>
                    <select id="campo-categoria" name="categoria" class="entrada-tienda mt-1.5" required>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->value }}" @selected(old('categoria', $categoriaElegida) === $categoria->value)>{{ $categoria->etiqueta() }}</option>
                        @endforeach
                    </select>
                    @error('categoria')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
                <x-campo nombre="pedido_numero" etiqueta="Número de pedido" inputmode="numeric" maxlength="12" placeholder="Si es sobre un pedido" :valor="$pedidoElegido" />
            </div>
            <x-campo nombre="asunto" etiqueta="Asunto" requerido maxlength="150" />
            <div>
                <label for="campo-mensaje" class="etiqueta">Qué pasó</label>
                <textarea id="campo-mensaje" name="mensaje" rows="6" maxlength="5000" required class="entrada-tienda mt-1.5 {{ $errors->has('mensaje') ? 'entrada-error' : '' }}">{{ old('mensaje') }}</textarea>
                @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="boton boton-tienda w-full sm:w-auto" data-texto-enviando="Enviando…">Enviar</button>
        </form>
    </div>
</x-layouts.vitrina>
