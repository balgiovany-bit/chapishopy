<?php

namespace Tests\Feature\Checkout;

use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Vitrina\ServicioCarrito;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 4, con concurrencia real: dos procesos PHP
 * separados, cada uno con su conexión a MySQL, compran en el mismo instante.
 *
 * - La última unidad: un pedido pasa, el otro se rechaza limpiamente y el
 *   stock termina en cero, nunca negativo.
 * - El doble clic: dos envíos con la misma llave crean un solo pedido.
 *
 * Usa truncado: los procesos hijos solo ven datos confirmados.
 */
class ConcurrenciaUltimaUnidadTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, DatabaseTruncation;

    private const RONDAS = 3;

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    /**
     * @param  list<array{0: string, 1: string}>  $compras  [token, llave] por proceso
     * @return list<array<string, mixed>>
     */
    private function comprarALaVez(Tienda $tienda, int $puntoRetiroId, array $compras): array
    {
        $instante = microtime(true) + 2.5;
        $entorno = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
            'BCRYPT_ROUNDS' => '4',
            'PUNTO_RETIRO_ID' => (string) $puntoRetiroId,
            // Comprar exige cuenta: los dos procesos compran con la misma, como dos pestañas.
            'CLIENTE_ID' => (string) $this->compradorCon($tienda, 'concurrente@correo.test', 'Comprador concurrente')->id,
        ];

        $resultados = Process::concurrently(function (Pool $pool) use ($compras, $tienda, $instante, $entorno) {
            foreach ($compras as [$token, $llave]) {
                $pool->path(base_path())->env($entorno)->timeout(60)->command([
                    PHP_BINARY, 'tests/Concurrencia/comprar.php', (string) $tienda->id, $token, $llave, sprintf('%.4f', $instante),
                ]);
            }
        });

        return collect($resultados)->map(function ($proceso) {
            $this->assertTrue($proceso->successful(), 'El proceso comprador falló: '.$proceso->errorOutput().$proceso->output());

            return json_decode(trim($proceso->output()), true, flags: JSON_THROW_ON_ERROR);
        })->values()->all();
    }

    private function carritoCon(Tienda $tienda, Variante $variante): string
    {
        return $this->enTienda($tienda, fn () => app(ServicioCarrito::class)->agregar(null, $variante->id, 1));
    }

    public function test_dos_compras_simultaneas_de_la_ultima_unidad_una_pasa_y_la_otra_se_rechaza(): void
    {
        $this->crearUbicaciones();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $punto = $this->crearPuntoRetiro($tienda);

        foreach (range(1, self::RONDAS) as $ronda) {
            $variante = $this->varianteDe($this->crearProductoSimple($tienda, "Última taza {$ronda}", '45.00', stock: 1));
            $compras = [
                [$this->carritoCon($tienda, $variante), (string) Str::uuid()],
                [$this->carritoCon($tienda, $variante), (string) Str::uuid()],
            ];

            $resultados = collect($this->comprarALaVez($tienda, $punto->id, $compras));

            $this->assertSame(1, $resultados->where('resultado', 'pedido')->count(), "Ronda {$ronda}: ".json_encode($resultados));
            $this->assertSame(1, $resultados->where('resultado', 'rechazo')->count(), "Ronda {$ronda}: ".json_encode($resultados));
            $this->assertSame('carrito', $resultados->firstWhere('resultado', 'rechazo')['campo']);

            $this->enTienda($tienda, function () use ($variante, $ronda) {
                $this->assertSame(0, Variante::find($variante->id)->stock, "Ronda {$ronda}: el stock debe quedar en cero.");
                $this->assertSame(1, MovimientoInventario::where('variante_id', $variante->id)->where('tipo', 'venta')->count());
            });
        }

        $this->enTienda($tienda, fn () => $this->assertSame(self::RONDAS, Pedido::count()));
    }

    public function test_el_doble_clic_simultaneo_con_la_misma_llave_crea_un_solo_pedido(): void
    {
        $this->crearUbicaciones();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $punto = $this->crearPuntoRetiro($tienda);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', stock: 5));
        $token = $this->carritoCon($tienda, $variante);
        $llave = (string) Str::uuid();

        $resultados = collect($this->comprarALaVez($tienda, $punto->id, [[$token, $llave], [$token, $llave]]));

        $this->assertSame(2, $resultados->where('resultado', 'pedido')->count(), json_encode($resultados));
        $this->assertSame(1, $resultados->pluck('pedido')->unique()->count(), 'Los dos envíos deben devolver el mismo pedido.');
        $this->enTienda($tienda, function () use ($variante) {
            $this->assertSame(1, Pedido::count());
            $this->assertSame(4, Variante::find($variante->id)->stock);
        });
    }
}
