@php
    $fin = $suscripcion->finVigencia();
    $gracia = $suscripcion->finDeGracia();
@endphp
<x-correo :tienda="$tienda" :titulo="$aviso->asunto()">
    <p style="margin:0 0 16px;">Hola. Le escribimos de {{ config('app.name') }} sobre la suscripción de <strong>{{ $tienda->nombre }}</strong> (plan {{ $suscripcion->plan?->nombre }}).</p>
    <p style="margin:0 0 16px;">
        @switch($aviso)
            @case(App\Enums\AvisoSuscripcion::SieteDias)
            @case(App\Enums\AvisoSuscripcion::UnDia)
                Su plan vence el <strong><x-fecha :valor="$fin" formato="j \d\e F" /></strong>. Para que su tienda siga vendiendo sin interrupción, renueve antes de esa fecha.
                @break
            @case(App\Enums\AvisoSuscripcion::Vencida)
                Su plan venció. Su tienda sigue abierta durante el periodo de gracia, hasta el <strong><x-fecha :valor="$gracia" formato="j \d\e F" /></strong>. Después, la vitrina se apagará y el panel quedará en solo lectura.
                @break
            @case(App\Enums\AvisoSuscripcion::Suspendida)
                Terminó el periodo de gracia: su vitrina está apagada y el panel en solo lectura. Sus productos, pedidos y facturas se conservan. Regularice el pago para volver a operar.
                @break
        @endswitch
    </p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Abrir mi panel</a></p>
    <p style="margin:16px 0 0;font-size:13px;color:#57534e;">¿Dudas con su plan? Escríbanos desde «Soporte y quejas» en su panel.</p>
</x-correo>
