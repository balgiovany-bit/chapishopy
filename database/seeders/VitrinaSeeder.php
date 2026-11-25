<?php

namespace Database\Seeders;

use App\Enums\PlantillaVitrina;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Contenido\ServicioPaginas;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Vitrinas de ejemplo: cada tienda con su plantilla, sus colores, un producto
 * destacado y sus páginas de envíos y devoluciones. Idempotente: se puede
 * correr sobre una base ya sembrada sin duplicar nada. Solo desarrollo.
 */
class VitrinaSeeder extends Seeder
{
    /** [primario, secundario] por tienda, en el orden de DatabaseSeeder. */
    private const PALETAS = [
        ['#6B3E26', '#E9B44C'], // café
        ['#9F1239', '#1D4ED8'], // textiles
        ['#9A3412', '#F59E0B'], // cerámica
        ['#BE185D', '#FBCFE8'], // dulces
        ['#1E3A8A', '#FACC15'], // ferretería
        ['#0F766E', '#F97316'], // librería
        ['#292524', '#D6D3D1'], // calzado
        ['#047857', '#A7F3D0'], // jade
        ['#3F6212', '#FDE047'], // huerto
        ['#111827', '#F472B6'], // moda
    ];

    private const PAGINAS = [
        ['Envíos y entregas', "Enviamos a los 22 departamentos de Guatemala.\n\nEn la ciudad capital entregamos en 1 a 2 días hábiles; en el interior, de 2 a 5 días hábiles. El costo del envío se calcula al finalizar la compra según su municipio."],
        ['Cambios y devoluciones', '<p>Si su producto llegó dañado o no es lo que pidió, escríbanos dentro de los <strong>8 días</strong> siguientes a la entrega.</p><ul><li>El producto debe estar sin uso y en su empaque.</li><li>Le devolvemos el dinero por el mismo medio de pago.</li></ul>'],
        ['Quiénes somos', "Somos un comercio guatemalteco que vende en línea con Tienda Universal.\n\nCada pedido sale con su factura electrónica."],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Las vitrinas de ejemplo no se cargan en producción.');
        }

        $contexto = app(ContextoTienda::class);

        Tienda::orderBy('id')->get()->each(function (Tienda $tienda, int $indice) use ($contexto) {
            [$primario, $secundario] = self::PALETAS[$indice % count(self::PALETAS)];
            $plantilla = PlantillaVitrina::cases()[$indice % count(PlantillaVitrina::cases())];

            $contexto->ejecutarEn($tienda, function () use ($primario, $secundario, $plantilla) {
                TiendaApariencia::firstOrCreate([])->fill([
                    'color_primario' => $primario,
                    'color_secundario' => $secundario,
                    'plantilla' => $plantilla,
                ])->save();

                $primero = Producto::where('activo', true)->orderBy('id')->first();
                if ($primero !== null && ! $primero->destacado) {
                    app(ServicioProductos::class)->actualizar($primero, ['nombre' => $primero->nombre, 'destacado' => true]);
                }

                foreach (self::PAGINAS as $orden => [$titulo, $contenido]) {
                    if (! Pagina::where('titulo', $titulo)->exists()) {
                        app(ServicioPaginas::class)->crear(['titulo' => $titulo, 'contenido' => $contenido, 'publicada' => true, 'orden' => $orden]);
                    }
                }
            });
        });
    }
}
