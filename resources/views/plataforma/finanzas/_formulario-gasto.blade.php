{{-- Campos del gasto, para registrar y para editar. --}}
{{-- Recibe $gasto explícito: nulo al registrar. --}}
<x-campo nombre="concepto" etiqueta="Concepto" requerido maxlength="120" :valor="$gasto?->concepto" placeholder="Servidor de producción" />
<div>
    <label for="campo-categoria" class="etiqueta">Categoría</label>
    <select id="campo-categoria" name="categoria" class="entrada">
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria->value }}" @selected(old('categoria', $gasto?->categoria?->value) === $categoria->value)>{{ $categoria->etiqueta() }}</option>
        @endforeach
    </select>
</div>
<x-campo nombre="proveedor" etiqueta="Proveedor" maxlength="120" :valor="$gasto?->proveedor" />
<div class="grid grid-cols-[1fr_7rem] gap-3">
    <x-campo nombre="monto" etiqueta="Monto" requerido inputmode="decimal" placeholder="0.00" :valor="$gasto?->monto" />
    <div>
        <label for="campo-moneda" class="etiqueta">Moneda</label>
        <select id="campo-moneda" name="moneda" class="entrada">
            <option value="GTQ" @selected(old('moneda', $gasto?->moneda) === 'GTQ')>Q</option>
            <option value="USD" @selected(old('moneda', $gasto?->moneda) === 'USD')>US$</option>
        </select>
    </div>
</div>
<x-campo nombre="tipo_cambio" etiqueta="Tipo de cambio" inputmode="decimal" placeholder="7.75"
    :valor="$gasto?->enDolares() ? $gasto->tipo_cambio : null"
    ayuda="Solo para dólares: quetzales por dólar con que se pagó. Queda fijo en el gasto." />
<div>
    <label for="campo-periodicidad" class="etiqueta">Se paga</label>
    <select id="campo-periodicidad" name="periodicidad" class="entrada">
        @foreach ($periodicidades as $periodicidad)
            <option value="{{ $periodicidad->value }}" @selected(old('periodicidad', $gasto?->periodicidad?->value) === $periodicidad->value)>{{ $periodicidad->etiqueta() }}</option>
        @endforeach
    </select>
</div>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
    <x-campo nombre="vigente_desde" etiqueta="Desde" tipo="date" requerido :valor="$gasto?->vigente_desde?->toDateString() ?? now()->startOfMonth()->toDateString()"
        ayuda="Si es único, la fecha en que se pagó." />
    <x-campo nombre="vigente_hasta" etiqueta="Hasta" tipo="date" :valor="$gasto?->vigente_hasta?->toDateString()" ayuda="Vacío: sigue vigente." />
</div>
<x-campo nombre="notas" etiqueta="Notas" maxlength="255" :valor="$gasto?->notas" />
