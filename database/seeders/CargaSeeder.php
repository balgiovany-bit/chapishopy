<?php

namespace Database\Seeders;

use App\Enums\RubroTienda;
use App\Models\Cliente;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Producto;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Rules\NitGuatemala;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Pedidos\ServicioEnvios;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Tienda "carga" para la prueba con k6 (docs/prueba-de-carga.md): un producto
 * con stock de sobra y una edición limitada, punto de retiro y contra entrega.
 * Usa los mismos servicios que el registro y el panel, sin Faker (que no va en
 * la imagen de producción). Idempotente; nunca en producción.
 *
 *   php artisan db:seed --class=CargaSeeder --force
 */
class CargaSeeder extends Seeder
{
    public const STOCK_LIMITADO = 50;

    /** Uno por usuario de k6 (tests/carga/compra.js usa el número de su usuario virtual). */
    public const COMPRADORES = 200;

    /** No es secreta: la tienda de carga nunca existe en producción. */
    public const CONTRASENA_COMPRADORES = 'Compra-de-carga-2026';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de la prueba de carga no se cargan en producción.');
        }

        $this->call([PlanesSeeder::class, UbicacionesSeeder::class]);

        if (Tienda::where('slug', 'carga')->exists()) {
            $this->command?->info('La tienda "carga" ya existe.');

            return;
        }

        $tiendas = app(ServicioTiendas::class);
        [$tienda, $dueno] = $tiendas->registrar([
            // El enlace sale del nombre: «Carga» da /tienda/carga, la que usa k6.
            'nombre_tienda' => 'Carga',
            'rubro' => RubroTienda::Alimentos->value,
            'nombre_dueno' => 'Dueño de carga',
            'email_dueno' => 'dueno@carga.test',
            'password' => Str::password(32),
            'telefono' => '22223333',
        ]);

        $municipio = Municipio::where('nombre', 'Guatemala')->whereHas('departamento', fn ($consulta) => $consulta->where('nombre', 'Guatemala'))->firstOrFail();
        $tiendas->actualizarDatos($tienda, [
            'nit' => '1234567'.NitGuatemala::verificadorDe('1234567'),
            'direccion' => '6a. avenida 10-20 zona 1',
            'departamento_id' => $municipio->departamento_id,
            'municipio_id' => $municipio->id,
        ]);

        app(ContextoTienda::class)->ejecutarEn($tienda, function () use ($dueno, $municipio) {
            $productos = app(ServicioProductos::class);
            // Sin categoría no se crean productos ni se abre la tienda.
            $categoria = app(ServicioCategorias::class)->crear(['nombre' => 'Café']);

            foreach ([['Café de carga', '85.00', 1000000], ['Edición limitada', '150.00', self::STOCK_LIMITADO]] as [$nombre, $precio, $stock]) {
                $producto = $productos->crear([
                    'nombre' => $nombre, 'categoria_id' => $categoria->id, 'tiene_opciones' => false,
                    'sku' => null, 'precio' => $precio, 'stock' => $stock,
                ], $dueno);
                $productos->publicar($producto);
            }

            $envios = app(ServicioEnvios::class);
            $envios->guardarTarifa(null, [
                'departamento_id' => Departamento::where('nombre', 'Guatemala')->value('id'), 'municipio_id' => null,
                'costo' => '25.00', 'dias_estimados' => 1, 'monto_envio_gratis' => null, 'activa' => true,
            ]);
            $envios->guardarPunto(null, [
                'nombre' => 'Bodega de carga', 'departamento_id' => $municipio->departamento_id, 'municipio_id' => $municipio->id,
                'direccion' => '6a. avenida 10-20 zona 1', 'horario' => 'Todos los días', 'activo' => true,
            ]);

            // Comprar exige cuenta: un comprador ya verificado por cada usuario de k6.
            $hash = Hash::make(self::CONTRASENA_COMPRADORES);
            for ($numero = 1; $numero <= self::COMPRADORES; $numero++) {
                $cliente = new Cliente(['nombre' => 'Comprador '.$numero, 'email' => "comprador{$numero}@carga.test", 'telefono' => '55551234']);
                $cliente->forceFill(['password' => $hash, 'email_verified_at' => now()])->save();
            }

            $this->command?->info('Productos: '.Producto::pluck('slug')->implode(', '));
        });

        $tiendas->publicarDesdePanel($tienda->refresh());
    }
}
