<?php

return [

    /*
    | Llave con la que se cifran las credenciales de pasarela de cada tienda.
    | Es distinta de APP_KEY a propósito: rotar APP_KEY por cualquier otra
    | razón no debe dejar ilegibles las credenciales de los comercios, y una
    | APP_KEY filtrada no debe bastar para cobrar en su nombre.
    | Formato: base64:<32 bytes>. Genérela con:
    |   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
    */
    'llave_cifrado' => env('PASARELA_LLAVE_CIFRADO'),

    /*
    | Segundos de tolerancia entre la marca de tiempo firmada del webhook y el
    | reloj del servidor. Un mensaje capturado no se puede reenviar después.
    */
    'ventana_segundos' => (int) env('PASARELA_VENTANA_SEGUNDOS', 300),

    /*
    | Simulador de pasarela: una implementación más de la interfaz de cobro,
    | que firma sus webhooks con el mismo algoritmo. Nunca en producción salvo
    | que se habilite a propósito.
    */
    'simulador' => (bool) env('PASARELA_SIMULADOR', env('APP_ENV') !== 'production'),

    /*
    | Minutos que un pedido con tarjeta puede seguir pendiente antes de liberar
    | su stock. Transferencia usa plataforma.minutos_pedido_pendiente; contra
    | entrega no vence sola (se paga al recibir).
    */
    'minutos_pago_tarjeta' => (int) env('PASARELA_MINUTOS_PAGO_TARJETA', 60),

    /*
    | Conciliación (pagos:conciliar): si el webhook no llega, una tarea pregunta a la
    | pasarela por los pagos con tarjeta pendientes. Espera unos minutos para darle
    | tiempo al webhook, y no revisa pagos más viejos que la ventana.
    */
    'minutos_espera_conciliacion' => (int) env('PASARELA_MINUTOS_ESPERA_CONCILIACION', 5),
    'horas_conciliacion' => (int) env('PASARELA_HORAS_CONCILIACION', 48),

    /*
    | Marcas de tarjeta que se le muestran al comprador. Solo informativo: la
    | pasarela decide qué acepta. Visa y Mastercard las aceptan las pasarelas
    | de Guatemala; agregue otras cuando el contrato de la pasarela las incluya.
    */
    'marcas_tarjeta' => array_values(array_filter(array_map('trim', explode(',', (string) env('PASARELA_MARCAS_TARJETA', 'Visa,Mastercard'))))),

];
