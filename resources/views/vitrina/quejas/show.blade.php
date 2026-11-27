<x-layouts.vitrina titulo="Su queja #{{ $solicitud->id }}">
    <div class="mx-auto max-w-2xl px-5 sm:px-8">
        <p class="text-sm text-stone-500">Queja #{{ $solicitud->id }} · <x-fecha :valor="$solicitud->created_at" formato="j M Y" /></p>
        <div class="mt-1 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $solicitud->asunto }}</h1>
            <x-insignia :tono="$solicitud->estado->tono()">{{ $solicitud->estado->etiqueta() }}</x-insignia>
        </div>
        <p class="mt-3 rounded-caja bg-tienda/5 px-4 py-3 text-xs leading-relaxed text-stone-600 ring-1 ring-tienda/15">
            Guarde la dirección de esta página: es su enlace privado para ver las respuestas. No la comparta.
        </p>

        <x-soporte.conversacion :mensajes="$mensajes" perspectiva="comprador" class="mt-8" />

        @if ($solicitud->estado !== App\Enums\EstadoSolicitud::Cerrada)
            <form method="POST" action="{{ $accionResponder }}" class="mt-8 space-y-4" data-envio-unico>
                @csrf
                <label for="campo-mensaje" class="etiqueta">Responder</label>
                <textarea id="campo-mensaje" name="mensaje" rows="4" maxlength="5000" required class="entrada-tienda {{ $errors->has('mensaje') ? 'entrada-error' : '' }}">{{ old('mensaje') }}</textarea>
                @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
                <button type="submit" class="boton boton-tienda" data-texto-enviando="Enviando…">Enviar respuesta</button>
            </form>
        @else
            <p class="mt-8 text-sm text-stone-500">Esta queja está cerrada. Si necesita algo más, presente una nueva.</p>
        @endif
    </div>
</x-layouts.vitrina>
