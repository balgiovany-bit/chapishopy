{{-- Selector de marca del producto. $actual es la marca guardada (o null). --}}
<div>
    <label for="campo-marca" class="etiqueta">Marca <span class="font-normal text-stone-400">(opcional)</span></label>
    <select id="campo-marca" name="marca_id" class="entrada">
        <option value="">Sin marca</option>
        @foreach ($marcas as $marca)
            <option value="{{ $marca->id }}" @selected((string) old('marca_id', $actual) === (string) $marca->id)>{{ $marca->nombre }}</option>
        @endforeach
    </select>
    @error('marca_id')
        <p class="error-campo">{{ $message }}</p>
    @else
        <p class="ayuda">¿No está? <a href="{{ route('panel.marcas.index') }}" class="font-medium text-marca-700 hover:underline" target="_blank" rel="noopener">Créela en Marcas</a>.</p>
    @enderror
</div>
