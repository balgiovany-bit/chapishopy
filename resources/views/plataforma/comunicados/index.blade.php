<x-layouts.plataforma titulo="Comunicados">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Comunicados"
        descripcion="Avisos que ven todas las tiendas arriba de su panel: mantenimientos, novedades o cambios importantes." />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_24rem] lg:items-start">
        <section class="tarjeta overflow-hidden">
            @forelse ($comunicados as $comunicado)
                <article class="border-b border-stone-100 px-6 py-4 last:border-b-0 {{ $comunicado->vigente() ? '' : 'opacity-60' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-stone-900">{{ $comunicado->titulo }}</p>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $comunicado->tono->etiqueta() }} ·
                                desde <x-fecha :valor="$comunicado->visible_desde" formato="j M Y, H:i" />
                                @if ($comunicado->visible_hasta) hasta <x-fecha :valor="$comunicado->visible_hasta" formato="j M Y, H:i" />@endif
                                · {{ $comunicado->autor?->nombre }}
                            </p>
                        </div>
                        @if ($comunicado->retirado_at)
                            <x-insignia tono="neutro">Retirado</x-insignia>
                        @elseif ($comunicado->vigente())
                            <form method="POST" action="{{ route('plataforma.comunicados.retirar', $comunicado) }}" data-confirmar="¿Retirar «{{ $comunicado->titulo }}»?">
                                @csrf
                                @method('PATCH')
                                <x-boton variante="secundario" chico>Retirar</x-boton>
                            </form>
                        @else
                            <x-insignia tono="neutro">{{ $comunicado->visible_desde->isFuture() ? 'Programado' : 'Terminado' }}</x-insignia>
                        @endif
                    </div>
                    <p class="mt-2 text-sm whitespace-pre-line text-stone-700">{{ $comunicado->cuerpo }}</p>
                </article>
            @empty
                <x-estado-vacio icono="info" titulo="Aún no hay comunicados" />
            @endforelse
        </section>

        <form method="POST" action="{{ route('plataforma.comunicados.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            <h2 class="text-sm font-semibold text-stone-900">Nuevo comunicado</h2>
            <x-campo nombre="titulo" etiqueta="Título" requerido maxlength="120" />
            <div>
                <label for="campo-cuerpo" class="etiqueta">Texto</label>
                <textarea id="campo-cuerpo" name="cuerpo" rows="5" maxlength="2000" required class="entrada {{ $errors->has('cuerpo') ? 'entrada-error' : '' }}">{{ old('cuerpo') }}</textarea>
                @error('cuerpo')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="campo-tono" class="etiqueta">Tipo</label>
                <select id="campo-tono" name="tono" class="entrada">
                    @foreach ($tonos as $tono)
                        <option value="{{ $tono->value }}" @selected(old('tono') === $tono->value)>{{ $tono->etiqueta() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                <x-campo nombre="visible_desde" etiqueta="Desde" tipo="datetime-local" ayuda="Vacío: desde ahora." />
                <x-campo nombre="visible_hasta" etiqueta="Hasta" tipo="datetime-local" ayuda="Vacío: hasta que lo retire." />
            </div>
            <x-boton class="w-full" data-texto-enviando="Publicando…">Publicar</x-boton>
        </form>
    </div>
</x-layouts.plataforma>
