@php
    $esNota = $documento->tipo_dte === App\Enums\TipoDte::Ncre;
@endphp
<x-correo :tienda="$tienda" :titulo="($esNota ? 'Nota de crédito' : 'Factura').' de su pedido #'.$documento->pedido->numero">
    <p style="margin:0 0 16px;">
        @if ($esNota)
            Adjuntamos la nota de crédito por <strong><x-dinero :monto="$documento->total" /></strong> que corrige la factura de su pedido.
        @else
            Su pago está confirmado. Adjuntamos su {{ mb_strtolower($documento->tipo_dte->etiqueta()) }} por <strong><x-dinero :monto="$documento->total" /></strong>.
        @endif
    </p>
    <p style="margin:0 0 16px;font-size:13px;color:#57534e;">
        Serie {{ $documento->serieSat() }} · número {{ $documento->numeroSat() }}<br>
        Autorización {{ $documento->uuid_autorizacion }}
    </p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
    @if (app(App\Servicios\Fiscal\Certificacion\Certificador::class)->esSimulado())
        <p style="margin:12px 0 0;font-size:12px;color:#92400e;">Documento de demostración: certificación simulada, sin validez fiscal.</p>
    @endif
</x-correo>
