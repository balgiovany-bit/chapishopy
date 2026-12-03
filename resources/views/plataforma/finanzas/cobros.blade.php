<x-layouts.plataforma titulo="Cobros de suscripción">
    <x-encabezado-pagina antetitulo="Finanzas" titulo="Cobros de suscripción"
        descripcion="Lo que de verdad entró por las suscripciones. Un cobro equivocado no se borra: se anula con su motivo y deja de sumar." />

    @include('plataforma.finanzas._navegacion')

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_24rem] lg:items-start">
        <section class="tarjeta overflow-hidden">
            @forelse ($cobros as $cobro)
                <article @class(['border-b border-stone-100 px-6 py-4 last:border-b-0', 'opacity-60' => $cobro->anulado()])>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-stone-900">
                                {{ $cobro->tienda?->nombre }}
                                <span class="font-normal text-stone-500">· {{ $cobro->plan?->nombre ?? 'Sin plan' }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $cobro->cobrado_el->translatedFormat('j M Y') }} · {{ $cobro->metodo->etiqueta() }}
                                @if ($cobro->referencia) · Ref. {{ $cobro->referencia }} @endif
                                @if ($cobro->periodo_desde && $cobro->periodo_hasta) · Periodo {{ $cobro->periodo_desde->translatedFormat('j M') }} – {{ $cobro->periodo_hasta->translatedFormat('j M Y') }} @endif
                                · {{ $cobro->registradoPor?->nombre }}
                            </p>
                            @if ($cobro->notas)<p class="mt-1 text-xs text-stone-600">{{ $cobro->notas }}</p>@endif
                            @if ($cobro->anulado())
                                <p class="mt-1 text-xs text-red-700">Anulado el <x-fecha :valor="$cobro->anulado_at" formato="j M Y" />: {{ $cobro->anulado_motivo }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <x-dinero :monto="$cobro->monto" class="text-sm font-semibold text-stone-900 {{ $cobro->anulado() ? 'line-through' : '' }}" />
                            @if ($cobro->anulado())
                                <x-insignia tono="neutro">Anulado</x-insignia>
                            @endif
                        </div>
                    </div>
                    @unless ($cobro->anulado())
                        <details class="mt-2" @if ($errors->anular->any() && (int) old('cobro_id') === $cobro->id) open @endif>
                            <summary class="cursor-pointer text-xs font-semibold text-stone-500 hover:text-red-700">Anular este cobro</summary>
                            <form method="POST" action="{{ route('plataforma.finanzas.cobros.anular', $cobro) }}" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-start"
                                data-confirmar="¿Anular el cobro de {{ $cobro->tienda?->nombre }}? Dejará de sumar al balance.">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="cobro_id" value="{{ $cobro->id }}">
                                <div class="flex-1">
                                    <label for="motivo-{{ $cobro->id }}" class="sr-only">Motivo</label>
                                    <input id="motivo-{{ $cobro->id }}" name="motivo" required minlength="10" maxlength="255" placeholder="Motivo (queda en la bitácora)" class="entrada py-2 text-sm">
                                    @if ((int) old('cobro_id') === $cobro->id)
                                        @error('motivo', 'anular')<p class="error-campo">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                                <x-boton variante="secundario" chico>Anular</x-boton>
                            </form>
                        </details>
                    @endunless
                </article>
            @empty
                <x-estado-vacio icono="tarjeta" titulo="Aún no hay cobros registrados" descripcion="Registre cada pago de suscripción cuando entre a la cuenta." />
            @endforelse
            @if ($cobros->hasPages())
                <div class="border-t border-stone-100 px-6 py-3">{{ $cobros->links() }}</div>
            @endif
        </section>

        <form method="POST" action="{{ route('plataforma.finanzas.cobros.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            <h2 class="text-sm font-semibold text-stone-900">Registrar un cobro</h2>
            <div>
                <label for="campo-tienda_id" class="etiqueta">Tienda</label>
                <select id="campo-tienda_id" name="tienda_id" required class="entrada {{ $errors->has('tienda_id') ? 'entrada-error' : '' }}">
                    <option value="">Elija una tienda</option>
                    @foreach ($tiendas as $tienda)
                        <option value="{{ $tienda->id }}" @selected((int) old('tienda_id') === $tienda->id)>{{ $tienda->nombre }} ({{ $tienda->slug }})</option>
                    @endforeach
                </select>
                @error('tienda_id')<p class="error-campo">{{ $message }}</p>@enderror
                <p class="ayuda">El plan se toma de su suscripción vigente.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <x-campo nombre="monto" etiqueta="Monto en quetzales" requerido inputmode="decimal" placeholder="0.00" />
                <x-campo nombre="cobrado_el" etiqueta="Fecha en que entró" tipo="date" requerido :valor="now()->toDateString()" :max="now()->toDateString()" />
            </div>
            <div>
                <label for="campo-metodo" class="etiqueta">Método</label>
                <select id="campo-metodo" name="metodo" class="entrada">
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->value }}" @selected(old('metodo') === $metodo->value)>{{ $metodo->etiqueta() }}</option>
                    @endforeach
                </select>
            </div>
            <x-campo nombre="referencia" etiqueta="Referencia" maxlength="80" ayuda="Número de boleta, transferencia o autorización." />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <x-campo nombre="periodo_desde" etiqueta="Periodo desde" tipo="date" />
                <x-campo nombre="periodo_hasta" etiqueta="Periodo hasta" tipo="date" />
            </div>
            <x-campo nombre="notas" etiqueta="Notas" maxlength="255" />
            <x-boton class="w-full" data-texto-enviando="Registrando…">Registrar cobro</x-boton>
        </form>
    </div>
</x-layouts.plataforma>
