{{-- Mensajes de una sola vez que dejan los controladores en la sesión. Sin mensajes no se pinta nada (ni su margen). --}}
@php
    $tipos = ['exito' => 'exito', 'aviso' => 'aviso', 'error' => 'error', 'info' => 'info'];
    $hayMensajes = collect(array_keys($tipos))->contains(fn (string $llave) => session()->has($llave));
@endphp
@if ($hayMensajes)
    {{-- Con JavaScript, los de éxito salen como aviso flotante (interfaz.js); sin él, se ven aquí. --}}
    <div {{ $attributes->merge(['class' => 'space-y-3']) }} data-alertas-sesion>
        @foreach ($tipos as $llave => $tipo)
            @if (session()->has($llave))
                <x-alerta :tipo="$tipo" descartable>{{ session($llave) }}</x-alerta>
            @endif
        @endforeach
    </div>
@endif
