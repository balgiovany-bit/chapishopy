<x-layouts.panel :titulo="$campana->asunto">
    <a href="{{ route('panel.campanas.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Campañas
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$campana->asunto">
        <x-slot:acciones><x-insignia :tono="$campana->estado->tono()">{{ $campana->estado->etiqueta() }}</x-insignia></x-slot:acciones>
    </x-encabezado-pagina>

    @error('campana')<x-alerta tipo="error" class="mt-6">{{ $message }}</x-alerta>@enderror

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem]">
        {{-- Vista del correo, con el mismo texto escapado que recibe el comprador. --}}
        <section class="tarjeta p-6" aria-label="Vista previa del correo">
            <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">Vista previa</p>
            <h2 class="mt-3 text-xl font-bold text-stone-900">{{ $campana->titulo }}</h2>
            <p class="mt-3 text-sm text-stone-700">Hola, (nombre del comprador).</p>
            @foreach ($campana->parrafos() as $parrafo)
                <p class="mt-3 text-sm whitespace-pre-line text-stone-700">{{ $parrafo }}</p>
            @endforeach
            @if ($campana->boton_texto)
                <p class="mt-5">
                    <span class="inline-block rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white">{{ $campana->boton_texto }}</span>
                    <span class="ml-2 text-xs text-stone-500">
                        → {{ match ($campana->boton_destino) { 'productos' => 'todos los productos', 'categoria' => 'la categoría '.($campana->categoria?->nombre ?? ''), default => 'la portada' } }}
                    </span>
                </p>
            @endif
            <p class="mt-5 border-t border-stone-100 pt-3 text-xs text-stone-500">Al pie: «Le escribimos porque aceptó recibir promociones… Dejar de recibirlas».</p>
        </section>

        <aside class="space-y-4">
            @if ($campana->editable())
                <div class="tarjeta p-5">
                    <p class="text-sm text-stone-700">
                        Se enviará a <strong class="font-semibold text-stone-900">{{ $destinatarios }} {{ $destinatarios === 1 ? 'comprador' : 'compradores' }}</strong>
                        que aceptaron promociones y confirmaron su correo.
                    </p>
                    <p class="mt-2 text-xs text-stone-500">Este mes: {{ $enviadasEsteMes }} de {{ $porMes }} campañas.</p>
                    @can('update', $campana)
                        <div class="mt-4 space-y-2">
                            <form method="POST" action="{{ route('panel.campanas.prueba', $campana) }}" data-envio-unico>
                                @csrf
                                <x-boton variante="secundario" class="w-full" data-texto-enviando="Enviando…">Enviarme una prueba</x-boton>
                            </form>
                            <x-boton variante="secundario" class="w-full" :href="route('panel.campanas.edit', $campana)">Editar</x-boton>
                            <form method="POST" action="{{ route('panel.campanas.enviar', $campana) }}" data-envio-unico
                                data-confirmar="¿Enviar la campaña a {{ $destinatarios }} {{ $destinatarios === 1 ? 'comprador' : 'compradores' }}? Ya no se podrá cambiar.">
                                @csrf
                                <x-boton class="w-full" icono="megafono" data-texto-enviando="Enviando…">Enviar a mis compradores</x-boton>
                            </form>
                        </div>
                    @endcan
                </div>
            @else
                <div class="tarjeta p-5">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-600">Enviados</dt><dd class="font-semibold tabular-nums">{{ $campana->enviado }}</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-600">Por enviar</dt><dd class="font-semibold tabular-nums">{{ $campana->pendiente }}</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-600">Se dieron de baja antes</dt><dd class="font-semibold tabular-nums">{{ $campana->omitido }}</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-600">No se pudieron entregar</dt><dd class="font-semibold tabular-nums">{{ $campana->fallido }}</dd></div>
                    </dl>
                    <p class="mt-4 text-xs text-stone-500">
                        Empezó a enviarse el <x-fecha :valor="$campana->enviada_at" formato="j M Y, g:i a" />.
                        @if ($campana->pendiente > 0) Los correos salen por tandas; los que no caben hoy salen mañana. @endif
                    </p>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.panel>
