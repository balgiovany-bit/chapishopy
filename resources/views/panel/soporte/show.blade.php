<x-layouts.panel :titulo="$solicitud->asunto">
    <a href="{{ route('panel.soporte.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Soporte y quejas
    </a>
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $solicitud->asunto }}</h1>
        <x-insignia :tono="$solicitud->estado->tono()">{{ $solicitud->estado->etiqueta() }}</x-insignia>
    </div>
    <p class="mt-1 text-sm text-stone-500">
        #{{ $solicitud->id }} · {{ $solicitud->categoria->etiqueta() }} ·
        {{ $solicitud->origen === 'comprador' ? 'Queja de '.$solicitud->nombre_contacto.' ('.$solicitud->email_contacto.')' : 'Abierta por '.$solicitud->nombre_contacto }}
        @if ($solicitud->pedido) · Pedido #{{ $solicitud->pedido->numero }} @endif
    </p>

    <div class="mt-8 max-w-3xl">
        <x-soporte.conversacion :mensajes="$mensajes" perspectiva="comercio" />

        @can('responder', $solicitud)
            @if ($solicitud->estado !== App\Enums\EstadoSolicitud::Cerrada)
                <form method="POST" action="{{ route('panel.soporte.responder', $solicitud) }}" class="tarjeta mt-8 space-y-4 p-6" data-envio-unico>
                    @csrf
                    <label for="campo-mensaje" class="etiqueta">{{ $solicitud->origen === 'comprador' ? 'Responder al comprador' : 'Responder al equipo de '.config('app.name') }}</label>
                    <textarea id="campo-mensaje" name="mensaje" rows="4" maxlength="5000" required class="entrada {{ $errors->has('mensaje') ? 'entrada-error' : '' }}">{{ old('mensaje') }}</textarea>
                    @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
                    @if ($solicitud->origen === 'comprador')
                        <p class="text-xs text-stone-500">El comprador verá su respuesta en su enlace privado. El equipo de la plataforma también la ve.</p>
                    @endif
                    <div class="flex justify-end"><x-boton data-texto-enviando="Enviando…">Enviar</x-boton></div>
                </form>
            @else
                <p class="mt-8 text-sm text-stone-500">Esta solicitud está cerrada.</p>
            @endif
        @endcan
    </div>
</x-layouts.panel>
