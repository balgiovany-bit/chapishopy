<?php

namespace Database\Seeders;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de desarrollo: diez tiendas, porque un bug de aislamiento es invisible
 * con una sola. Nunca se ejecuta en producción.
 *
 * Todas las cuentas usan la contraseña UserFactory::CONTRASENA. El dueño y el
 * administrador deben activar el doble factor en su primer ingreso.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de desarrollo no se cargan en producción. Use PlanesSeeder.');
        }

        $this->call(PlanesSeeder::class);

        AdministradorPlataforma::factory()->create([
            'nombre' => 'Administración Plataforma',
            'email' => 'admin@tienda-universal.test',
        ]);

        $planes = Plan::orderBy('precio_mensual')->get();

        $comercios = [
            ['Café de Altura Antigua', 'cafe-antigua'],
            ['Textiles de Xela', 'textiles-xela'],
            ['Cerámica Chinautla', 'ceramica-chinautla'],
            ['Dulces de Antaño', 'dulces-de-antano'],
            ['Ferretería El Progreso', 'ferreteria-el-progreso'],
            ['Librería La Sexta', 'libreria-la-sexta'],
            ['Calzado Pastores', 'calzado-pastores'],
            ['Jade Maya Joyería', 'jade-maya'],
            ['Huerto Orgánico Atitlán', 'huerto-atitlan'],
            ['Moda Zona Viva', 'moda-zona-viva'],
        ];

        foreach ($comercios as $indice => [$nombre, $slug]) {
            $tienda = Tienda::factory()->create([
                'nombre' => $nombre,
                'slug' => $slug,
                // Una suspendida para ver ese estado en el panel.
                'estado' => $indice === 9 ? EstadoTienda::Suspendida : EstadoTienda::Activa,
            ]);

            $plan = $planes[$indice % $planes->count()];
            Suscripcion::factory()->for($tienda)->for($plan)->create([
                'estado' => $plan->dias_prueba > 0 ? EstadoSuscripcion::Prueba : EstadoSuscripcion::Activa,
                'inicia_en' => now()->subDays(3),
                'vence_en' => now()->addDays($plan->dias_prueba > 0 ? $plan->dias_prueba : 30),
            ]);

            User::factory()->for($tienda)->create([
                'nombre' => 'Dueño de '.$nombre,
                'email' => "dueno@{$slug}.test",
                'rol' => RolUsuario::Dueno,
            ]);

            User::factory()->for($tienda)->create([
                'email' => "empleado@{$slug}.test",
                'rol' => RolUsuario::Empleado,
            ]);
        }
    }
}
