@props([
    'nombre',
    'etiqueta',
    'tipo' => 'text',
    'valor' => null,
    'ayuda' => null,
    'requerido' => false,
    'id' => null,
])
@php
    $id ??= 'campo-'.str_replace(['[', ']', '.'], '-', $nombre);
    // vitrina[redes][facebook] -> vitrina.redes.facebook: así guarda Laravel errores y old().
    $clave = str_replace(['[', ']'], ['.', ''], $nombre);
    $error = $errors->first($clave);
    $esContrasena = $tipo === 'password';
    $valorMostrado = $esContrasena ? null : old($clave, $valor);
@endphp
<div {{ $attributes->only('class') }}>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $id }}" class="etiqueta">
            {{ $etiqueta }}
            @unless ($requerido)<span class="font-normal text-stone-400">(opcional)</span>@endunless
        </label>
        {{ $accesorio ?? '' }}
    </div>
    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $nombre }}"
            type="{{ $tipo }}"
            @if ($valorMostrado !== null) value="{{ $valorMostrado }}" @endif
            @if ($requerido) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($ayuda) aria-describedby="{{ $id }}-ayuda" @endif
            {{ $attributes->except('class')->merge(['class' => 'entrada'.($error ? ' entrada-error' : '').($esContrasena ? ' pr-20' : '')]) }}
        >
        @if ($esContrasena)
            <button type="button" data-ver-contrasena="{{ $id }}" aria-pressed="false"
                class="absolute inset-y-0 right-0 mt-1.5 px-3 text-xs font-semibold text-stone-500 hover:text-marca-700">Mostrar</button>
        @endif
    </div>
    @if ($error)
        <p id="{{ $id }}-error" class="error-campo">{{ $error }}</p>
    @elseif ($ayuda)
        <p id="{{ $id }}-ayuda" class="ayuda">{{ $ayuda }}</p>
    @endif
</div>
