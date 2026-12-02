<?php

/**
 * Un comprador en su propio proceso, para la prueba de concurrencia real de
 * la fase 4. Lo lanza ConcurrenciaUltimaUnidadTest dos veces a la vez; cada
 * proceso espera al mismo instante y crea el pedido de su carrito.
 *
 * Uso: php comprar.php {tienda_id} {token_carrito} {llave} {instante_unix_float}
 * Imprime una línea JSON: {"resultado":"pedido","pedido":ID} o {"resultado":"rechazo","campo":...}.
 *
 * Solo corre contra la base de pruebas: nunca toca la de desarrollo.
 */

use App\Models\Cliente;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pedidos\ServicioPedidos;
use Illuminate\Contracts\Console\Kernel;

if (! str_ends_with((string) getenv('DB_DATABASE'), '_pruebas')) {
    fwrite(STDERR, "Este script solo corre contra una base *_pruebas.\n");
    exit(2);
}

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $tiendaId, $token, $llave, $instante] = $argv;

$tienda = Tienda::findOrFail((int) $tiendaId);

// Barrera: los dos procesos arrancan la compra en el mismo instante.
while (microtime(true) < (float) $instante) {
    usleep(500);
}

try {
    $pedido = app(ContextoTienda::class)->ejecutarEn($tienda, fn () => app(ServicioPedidos::class)->crearDesdeCarrito($token, [
        'llave_idempotencia' => $llave,
        'nombre' => 'Comprador concurrente',
        'telefono' => '55551234',
        'metodo_entrega' => 'retiro',
        'punto_retiro_id' => (int) getenv('PUNTO_RETIRO_ID'),
        'nit' => 'CF',
        'nombre_facturacion' => 'Consumidor final',
        'metodo_pago' => 'contra_entrega',
    ], Cliente::findOrFail((int) getenv('CLIENTE_ID'))));

    echo json_encode(['resultado' => 'pedido', 'pedido' => $pedido->id]).PHP_EOL;
} catch (ReglaCheckout $e) {
    echo json_encode(['resultado' => 'rechazo', 'campo' => $e->campo, 'mensaje' => $e->getMessage()]).PHP_EOL;
}
