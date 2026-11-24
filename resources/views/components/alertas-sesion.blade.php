{{-- Mensajes de una sola vez que dejan los controladores en la sesión. --}}
<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach (['exito' => 'exito', 'aviso' => 'aviso', 'error' => 'error', 'info' => 'info'] as $llave => $tipo)
        @if (session()->has($llave))
            <x-alerta :tipo="$tipo" descartable>{{ session($llave) }}</x-alerta>
        @endif
    @endforeach
</div>
