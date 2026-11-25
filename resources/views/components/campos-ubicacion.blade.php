@props(['departamentos', 'municipios', 'departamentoId' => null, 'municipioId' => null, 'municipioOpcional' => false, 'prefijo' => 'ubicacion'])
{{-- Departamento y municipio dependiente. El servidor valida que el municipio sea del departamento. --}}
<div {{ $attributes->merge(['class' => 'grid gap-4 sm:grid-cols-2']) }}>
    <div>
        <label for="{{ $prefijo }}-departamento" class="etiqueta">Departamento</label>
        <select id="{{ $prefijo }}-departamento" name="departamento_id" class="entrada" required data-departamento-selector="{{ $prefijo }}-municipio">
            <option value="">Elija…</option>
            @foreach ($departamentos as $departamento)
                <option value="{{ $departamento->id }}" @selected((string) old('departamento_id', $departamentoId) === (string) $departamento->id)>{{ $departamento->nombre }}</option>
            @endforeach
        </select>
        @error('departamento_id')<p class="error-campo">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="{{ $prefijo }}-municipio" class="etiqueta">Municipio @if ($municipioOpcional)<span class="font-normal text-stone-400">(vacío = todo el departamento)</span>@endif</label>
        <select id="{{ $prefijo }}-municipio" name="municipio_id" class="entrada" @unless ($municipioOpcional) required @endunless>
            <option value="">{{ $municipioOpcional ? 'Todo el departamento' : 'Elija…' }}</option>
            @foreach ($municipios as $municipio)
                <option value="{{ $municipio->id }}" data-departamento="{{ $municipio->departamento_id }}" @selected((string) old('municipio_id', $municipioId) === (string) $municipio->id)>{{ $municipio->nombre }}</option>
            @endforeach
        </select>
        @error('municipio_id')<p class="error-campo">{{ $message }}</p>@enderror
    </div>
</div>
