<x-layouts.plataforma :titulo="$solicitud->asunto">
    <a href="{{ route('plataforma.soporte.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Soporte y quejas
    </a>
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $solicitud->asunto }}</h1>
        <x-insignia :tono="$solicitud->estado->tono()">{{ $solicitud->estado->etiqueta() }}</x-insignia>
        <x-insignia :tono="$solicitud->prioridad->tono()" :punto="false">Prioridad {{ mb_strtolower($solicitud->prioridad->etiqueta()) }}</x-insignia>
    </div>
    <p class="mt-1 text-sm text-stone-500">
        #{{ $solicitud->id }} · {{ $solicitud->categoria->etiqueta() }} ·
        <a href="{{ route('plataforma.tiendas.show', $solicitud->tienda) }}" class="font-medium text-marca-700 hover:underline">{{ $solicitud->tienda->nombre }}</a> ·
        {{ $solicitud->origen === 'comprador' ? 'Comprador' : 'Comercio' }}: {{ $solicitud->nombre_contacto }} ({{ $solicitud->email_contacto }})
        @if ($solicitud->pedido) · Pedido #{{ $solicitud->pedido->numero }} @endif
    </p>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem] lg:items-start">
        <div>
            <x-soporte.conversacion :mensajes="$mensajes" perspectiva="plataforma" />

            @can(App\Enums\RolPlataforma::SOPORTE)
                @if ($solicitud->estado !== App\Enums\EstadoSolicitud::Cerrada)
                    <form method="POST" action="{{ route('plataforma.soporte.responder', $solicitud) }}" class="tarjeta mt-8 space-y-4 p-6" data-envio-unico>
                        @csrf
                        <label for="campo-mensaje" class="etiqueta">Responder</label>
                        <textarea id="campo-mensaje" name="mensaje" rows="5" maxlength="5000" required class="entrada {{ $errors->has('mensaje') ? 'entrada-error' : '' }}">{{ old('mensaje') }}</textarea>
                        @error('mensaje')<p class="error-campo">{{ $message }}</p>@enderror
                        <label class="flex items-start gap-2 text-sm text-stone-700">
                            <input type="checkbox" name="interno" value="1" class="mt-0.5 size-4 rounded accent-marca-700">
                            <span><span class="font-medium text-stone-900">Nota interna</span><span class="block text-xs text-stone-500">Solo la ve el equipo. No cambia el estado.</span></span>
                        </label>
                        <p class="text-xs text-stone-500">
                            {{ $solicitud->origen === 'comprador' ? 'Lo ven el comprador (en su enlace) y la tienda.' : 'Lo ve el personal de la tienda en su panel.' }}
                            Si necesita revisar datos de la tienda, entre como soporte desde su ficha.
                        </p>
                        <div class="flex justify-end"><x-boton data-texto-enviando="Enviando…">Enviar</x-boton></div>
                    </form>
                @endif
            @endcan
        </div>

        <aside class="tarjeta p-6">
            <h2 class="text-sm font-semibold text-stone-900">Seguimiento</h2>
            @can(App\Enums\RolPlataforma::SOPORTE)
                <form method="POST" action="{{ route('plataforma.soporte.update', $solicitud) }}" class="mt-4 space-y-4" data-envio-unico>
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="campo-estado" class="etiqueta">Estado</label>
                        <select id="campo-estado" name="estado" class="entrada">
                            @foreach ($estados as $estado)
                                <option value="{{ $estado->value }}" @selected($solicitud->estado === $estado)>{{ $estado->etiqueta() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="campo-prioridad" class="etiqueta">Prioridad</label>
                        <select id="campo-prioridad" name="prioridad" class="entrada">
                            @foreach ($prioridades as $prioridad)
                                <option value="{{ $prioridad->value }}" @selected($solicitud->prioridad === $prioridad)>{{ $prioridad->etiqueta() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="campo-asignada" class="etiqueta">Asignada a</label>
                        <select id="campo-asignada" name="asignada_a" class="entrada">
                            <option value="">Nadie</option>
                            @foreach ($equipo as $miembro)
                                <option value="{{ $miembro->id }}" @selected($solicitud->asignada_a === $miembro->id)>{{ $miembro->nombre }}</option>
                            @endforeach
                        </select>
                        @error('asignada_a')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-boton variante="secundario" class="w-full">Guardar</x-boton>
                </form>
            @else
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Asignada a</dt><dd class="text-stone-900">{{ $solicitud->asignado?->nombre ?? 'Nadie' }}</dd></div>
                </dl>
                <p class="mt-4 text-xs text-stone-500">Su rol solo consulta.</p>
            @endcan
            <dl class="mt-6 space-y-2 border-t border-stone-100 pt-4 text-xs text-stone-500">
                <div class="flex justify-between"><dt>Abierta</dt><dd><x-fecha :valor="$solicitud->created_at" formato="j M Y, H:i" /></dd></div>
                @if ($solicitud->resuelta_at)<div class="flex justify-between"><dt>Resuelta</dt><dd><x-fecha :valor="$solicitud->resuelta_at" formato="j M Y, H:i" /></dd></div>@endif
            </dl>
        </aside>
    </div>
</x-layouts.plataforma>
