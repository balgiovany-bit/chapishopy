<h1 class="text-2xl font-bold tracking-tight">¿Cómo le pagan?</h1>
<p class="mt-2 text-stone-600">Elija una o las dos. La tienda nunca pide ni guarda números de tarjeta.</p>

<form method="POST" action="{{ route('panel.asistente.cobro') }}" class="mt-6 space-y-6" data-envio-unico>
    @csrf
    <fieldset class="rounded-xl p-5 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-marca-600">
        <legend class="sr-only">Transferencia o depósito</legend>
        <label class="flex items-start gap-3">
            <input type="checkbox" name="transferencia" value="1" class="mt-1 size-4 rounded accent-marca-700" @checked(old('transferencia', $transferencia !== null))>
            <span>
                <span class="block font-semibold text-stone-900">Transferencia o depósito</span>
                <span class="block text-sm text-stone-500">El comprador paga a su cuenta y sube la foto del comprobante; usted lo confirma en su banco.</span>
            </span>
        </label>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-campo nombre="banco" etiqueta="Banco" maxlength="80" placeholder="Banco Industrial" />
            <div>
                <label for="campo-tipo-cuenta" class="etiqueta">Tipo de cuenta</label>
                <select id="campo-tipo-cuenta" name="tipo_cuenta" class="entrada">
                    <option value="monetaria" @selected(old('tipo_cuenta') !== 'de ahorro')>Monetaria</option>
                    <option value="de ahorro" @selected(old('tipo_cuenta') === 'de ahorro')>De ahorro</option>
                </select>
            </div>
            <x-campo nombre="cuenta" etiqueta="Número de cuenta" maxlength="40" inputmode="numeric" placeholder="123-456789-0" />
            <x-campo nombre="titular" etiqueta="A nombre de" maxlength="120" :valor="$tienda->nombre" />
        </div>
        @if ($transferencia)
            <p class="mt-3 text-xs text-stone-500">Ya tiene datos de transferencia; si guarda aquí, se reemplazan.</p>
        @endif
    </fieldset>

    <fieldset class="rounded-xl p-5 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-marca-600">
        <legend class="sr-only">Contra entrega</legend>
        <input type="hidden" name="contra_entrega" value="0">
        <label class="flex items-start gap-3">
            <input type="checkbox" name="contra_entrega" value="1" class="mt-1 size-4 rounded accent-marca-700" @checked(old('contra_entrega', $contraEntrega))>
            <span>
                <span class="block font-semibold text-stone-900">Contra entrega</span>
                <span class="block text-sm text-stone-500">Le pagan al recibir o al recoger. La factura se emite cuando marca el pedido como entregado y cobrado.</span>
            </span>
        </label>
        @error('contra_entrega')<p class="error-campo">{{ $message }}</p>@enderror
    </fieldset>

    <p class="text-sm text-stone-500">¿Tarjeta de crédito o débito? Se activa en <a href="{{ route('panel.pagos.edit') }}" class="font-semibold text-marca-700 hover:underline">Cobros</a> cuando tenga cuenta con una pasarela de pago.</p>

    <x-boton icono="flecha-derecha" data-texto-enviando="Guardando…">Guardar y seguir</x-boton>
</form>
