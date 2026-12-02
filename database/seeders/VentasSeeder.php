<?php

namespace Database\Seeders;

use App\Enums\TipoCupon;
use App\Models\CredencialPasarela;
use App\Models\Cupon;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pagos\ServicioCredencialesPasarela;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pedidos\ServicioCupones;
use App\Servicios\Pedidos\ServicioEnvios;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Configuración de ventas de ejemplo: tarifas de envío, un punto de retiro y
 * dos cupones por tienda, creados con los mismos servicios del panel.
 * Idempotente: no duplica nada si se vuelve a correr. Solo desarrollo.
 */
class VentasSeeder extends Seeder
{
    /** [departamento, municipio o null, costo, días, envío gratis desde] */
    private const TARIFAS = [
        ['Guatemala', null, '35.00', 2, '400.00'],
        ['Guatemala', 'Guatemala', '25.00', 1, '300.00'],
        ['Sacatepéquez', null, '40.00', 2, null],
        ['Quetzaltenango', null, '50.00', 3, null],
        ['Escuintla', null, '45.00', 3, null],
    ];

    /** Sucursales de más por tienda: [nombre, municipio, dirección, latitud, longitud]. */
    private const SUCURSALES = [
        'armeria-el-quetzal' => [
            ['Sucursal zona 10', 'Guatemala', '12 calle 2-25, zona 10', '14.601100', '-90.510200'],
        ],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de ventas de ejemplo no se cargan en producción.');
        }

        $contexto = app(ContextoTienda::class);

        Tienda::with(['municipio', 'dueno'])->orderBy('id')->get()->each(function (Tienda $tienda) use ($contexto) {
            $contexto->ejecutarEn($tienda, function () use ($tienda) {
                $envios = app(ServicioEnvios::class);

                foreach (self::TARIFAS as [$departamentoNombre, $municipioNombre, $costo, $dias, $gratis]) {
                    $departamento = Departamento::where('nombre', $departamentoNombre)->first();
                    $municipio = $municipioNombre === null ? null : Municipio::where('departamento_id', $departamento?->id)->where('nombre', $municipioNombre)->first();

                    if ($departamento === null || TarifaEnvio::where('departamento_id', $departamento->id)->where('municipio_id', $municipio?->id)->exists()) {
                        continue;
                    }

                    $envios->guardarTarifa(null, [
                        'departamento_id' => $departamento->id, 'municipio_id' => $municipio?->id,
                        'costo' => $costo, 'dias_estimados' => $dias, 'monto_envio_gratis' => $gratis, 'activa' => true,
                    ]);
                }

                // El resto del país, con una tarifa general por departamento.
                Departamento::orderBy('codigo')->get(['id'])->each(function (Departamento $departamento) use ($envios) {
                    if (TarifaEnvio::where('departamento_id', $departamento->id)->whereNull('municipio_id')->doesntExist()) {
                        $envios->guardarTarifa(null, [
                            'departamento_id' => $departamento->id, 'municipio_id' => null,
                            'costo' => '60.00', 'dias_estimados' => 4, 'monto_envio_gratis' => '600.00', 'activa' => true,
                        ]);
                    }
                });

                if ($tienda->municipio !== null && PuntoRetiro::doesntExist()) {
                    $envios->guardarPunto(null, [
                        'nombre' => 'Local de '.$tienda->nombre,
                        'departamento_id' => $tienda->municipio->departamento_id,
                        'municipio_id' => $tienda->municipio_id,
                        'direccion' => $tienda->direccion ?? 'Dirección por confirmar',
                        'latitud' => $tienda->latitud,
                        'longitud' => $tienda->longitud,
                        'horario' => 'Lunes a sábado de 9:00 a 18:00',
                        'activo' => true,
                    ]);

                    // Sucursales de más, con su punto en el mapa («Dónde conseguirlo» en lo que solo está en vitrina).
                    foreach (self::SUCURSALES[$tienda->slug] ?? [] as [$nombre, $municipioNombre, $direccion, $latitud, $longitud]) {
                        $municipio = Municipio::where('nombre', $municipioNombre)->firstOrFail();
                        $envios->guardarPunto(null, [
                            'nombre' => $nombre, 'departamento_id' => $municipio->departamento_id, 'municipio_id' => $municipio->id,
                            'direccion' => $direccion, 'latitud' => $latitud, 'longitud' => $longitud,
                            'horario' => 'Lunes a viernes de 9:00 a 17:00, sábado de 9:00 a 13:00', 'activo' => true,
                        ]);
                    }
                }

                // Cobros: transferencia, contra entrega y el simulador de pasarela para pagar con tarjeta.
                $metodos = app(ServicioMetodosPago::class);
                if (blank($metodos->instruccionesTransferencia())) {
                    $metodos->guardar("Banco Industrial, cuenta monetaria 000-123456-7\nA nombre de {$tienda->nombre}", true);
                }
                if (config('pasarela.simulador') && filled(config('pasarela.llave_cifrado')) && CredencialPasarela::doesntExist()) {
                    app(ServicioCredencialesPasarela::class)->guardar('simulador', 'pk_sim_'.Str::random(16), 'sk_sim_'.Str::random(32), $tienda->dueno);
                }

                $cupones = app(ServicioCupones::class);
                foreach ([
                    ['BIENVENIDA10', TipoCupon::Porcentaje, '10', null],
                    ['ENVIOGRATIS', TipoCupon::EnvioGratis, '0', '200.00'],
                ] as [$codigo, $tipo, $valor, $minimo]) {
                    if (Cupon::where('codigo', $codigo)->doesntExist()) {
                        $cupones->guardar(null, [
                            'codigo' => $codigo, 'tipo' => $tipo, 'valor' => $valor, 'monto_minimo' => $minimo,
                            'inicia_at' => now()->subDay(), 'activo' => true,
                        ]);
                    }
                }
            });
        });
    }
}
