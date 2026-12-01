@php
    $nuevo = ! $cupon->exists;
    $zona = config('app.zona_horaria_visual');
    $fecha = fn ($valor) => $valor?->copy()->timezone($zona)->format('Y-m-d\TH:i');
@endphp
<x-layouts.panel :titulo="$nuevo ? 'Nuevo cupón' : 'Cupón '.$cupon->codigo">
    <a href="{{ route('panel.cupones.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Cupones
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$nuevo ? 'Nuevo cupón' : $cupon->codigo"
        :descripcion="$nuevo ? null : 'Usado '.$cupon->usos.' '.($cupon->usos === 1 ? 'vez' : 'veces').'.'" />

    <form method="POST" action="{{ $nuevo ? route('panel.cupones.store') : route('panel.cupones.update', $cupon) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @unless ($nuevo) @method('PUT') @endunless
        <div class="space-y-5 p-6">
            <x-campo nombre="codigo" etiqueta="Código" :valor="$cupon->codigo" requerido maxlength="40" class="font-mono" placeholder="BIENVENIDA10"
                ayuda="Letras, números y guiones. El comprador lo escribe en el checkout, sin importar mayúsculas." />
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="campo-tipo" class="etiqueta">Tipo</label>
                    <select id="campo-tipo" name="tipo" class="entrada" required>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}" @selected(old('tipo', $cupon->tipo?->value) === $tipo->value)>{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </select>
                    @error('tipo')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
                <x-campo nombre="valor" etiqueta="Valor" :valor="$cupon->exists ? $cupon->valor : null" inputmode="decimal"
                    ayuda="Porcentaje (1 a 100) o monto en quetzales. No aplica al envío gratis." />
            </div>
            <x-campo nombre="monto_minimo" etiqueta="Compra mínima (Q)" :valor="$cupon->monto_minimo" inputmode="decimal" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="inicia_at" etiqueta="Desde" tipo="datetime-local" :valor="$fecha($cupon->inicia_at)" />
                <x-campo nombre="termina_at" etiqueta="Hasta" tipo="datetime-local" :valor="$fecha($cupon->termina_at)" ayuda="Vacío: sin vencimiento." />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="limite_usos" etiqueta="Límite de usos en total" tipo="number" min="1" :valor="$cupon->limite_usos" />
                <x-campo nombre="limite_por_cliente" etiqueta="Límite por cliente" tipo="number" min="1" :valor="$cupon->limite_por_cliente" />
            </div>
            <label class="flex items-center gap-3 text-sm text-stone-700">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" class="size-4 rounded accent-marca-700" @checked(old('activo', $cupon->activo))>
                Activo
            </label>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="route('panel.cupones.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">{{ $nuevo ? 'Crear cupón' : 'Guardar' }}</x-boton>
        </div>
    </form>
</x-layouts.panel>
