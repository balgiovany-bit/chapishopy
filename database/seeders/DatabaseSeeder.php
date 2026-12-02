<?php

namespace Database\Seeders;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\RegimenFiscal;
use App\Enums\RolUsuario;
use App\Enums\RubroTienda;
use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Municipio;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Rules\NitGuatemala;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Datos de desarrollo: tres tiendas, una por plan, para revisar a mano lo que
 * cambia entre planes. Más de una porque un bug de aislamiento es invisible con
 * una sola. Dos en régimen general y una pequeño contribuyente, para poder
 * demostrar los dos tipos de documento fiscal. Nunca corre en producción.
 *
 * En desarrollo todas las cuentas usan la contraseña UserFactory::CONTRASENA.
 * Fuera de desarrollo (la demostración en la VM) esa contraseña es pública,
 * así que se exige DEMO_CONTRASENA y no se siembra la cuenta de plataforma:
 * se crea con plataforma:crear-administrador. El dueño y el administrador
 * deben activar el doble factor en su primer ingreso.
 */
class DatabaseSeeder extends Seeder
{
    private const CLIENTES_POR_TIENDA = 5;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de desarrollo no se cargan en producción. Use PlanesSeeder y UbicacionesSeeder.');
        }

        $desarrollo = app()->environment('local', 'testing');
        $contrasena = $desarrollo ? UserFactory::CONTRASENA : (string) config('plataforma.demo_contrasena');

        if (mb_strlen($contrasena) < 12 || (! $desarrollo && $contrasena === UserFactory::CONTRASENA)) {
            throw new RuntimeException('Fuera de desarrollo, defina DEMO_CONTRASENA en .env.docker: al menos 12 caracteres y distinta de la de prueba del repositorio.');
        }

        $hash = Hash::make($contrasena);

        $this->call([PlanesSeeder::class, UbicacionesSeeder::class]);

        if ($desarrollo) {
            AdministradorPlataforma::factory()->create([
                'nombre' => 'Administración Plataforma',
                'email' => 'admin@chapishopy.test',
            ]);
        }

        $planes = Plan::orderBy('orden')->get();
        $contexto = app(ContextoTienda::class);

        // [nombre, slug, municipio, tipo de tienda, latitud, longitud]. Una por plan, en
        // el orden de PlanesSeeder: Gratis, Emprendedor y Comercio (decisión del usuario, 02/12/2026).
        $comercios = [
            ['Armería El Quetzal', 'armeria-el-quetzal', 'Guatemala', RubroTienda::Armeria, '14.634915', '-90.506882'],
            ['Moda La Ceiba', 'moda-la-ceiba', 'Quetzaltenango', RubroTienda::Ropa, '14.834722', '-91.518056'],
            ['Tecno Kukulcán', 'tecno-kukulcan', 'Mixco', RubroTienda::Tecnologia, '14.630600', '-90.606400'],
        ];

        foreach ($comercios as $indice => [$nombre, $slug, $municipioNombre, $rubro, $latitud, $longitud]) {
            $municipio = Municipio::where('nombre', $municipioNombre)->firstOrFail();

            $tienda = Tienda::factory()->create([
                'nombre' => $nombre,
                'slug' => $slug,
                'rubro' => $rubro,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'nit' => ($base = (string) (1000000 + $indice * 7919)).NitGuatemala::verificadorDe($base),
                'regimen_fiscal' => $indice % 2 === 0 ? RegimenFiscal::General : RegimenFiscal::PequenoContribuyente,
                'departamento_id' => $municipio->departamento_id,
                'municipio_id' => $municipio->id,
                'direccion' => ($indice + 1).'a. calle '.($indice + 3).'-'.($indice + 10),
                'estado' => EstadoTienda::Activa,
            ]);

            $plan = $planes[$indice % $planes->count()];
            Suscripcion::factory()->for($tienda)->for($plan)->create([
                'estado' => $plan->esGratuito() ? EstadoSuscripcion::Activa : EstadoSuscripcion::Prueba,
                'inicia_at' => now()->subDays(3),
                'termina_at' => $plan->esGratuito() ? null : now()->addDays(11),
                'prueba_hasta' => $plan->esGratuito() ? null : now()->addDays(11),
            ]);

            $dueno = User::factory()->for($tienda)->create([
                'name' => 'Dueño de '.$nombre,
                'email' => "dueno@{$slug}.test",
                'password' => $hash,
                'rol' => RolUsuario::Dueno,
                'invitacion_aceptada_at' => now()->subDays(3),
            ]);

            User::factory()->for($tienda)->create([
                'email' => "empleado@{$slug}.test",
                'password' => $hash,
                'rol' => RolUsuario::Empleado,
                'invitado_por' => $dueno->id,
                'invitacion_aceptada_at' => now()->subDays(2),
            ]);

            // Clientes y direcciones son operativos: se crean dentro del ámbito de la tienda.
            $contexto->ejecutarEn($tienda, function () use ($municipio, $hash, $slug) {
                // Un comprador conocido por tienda, para entrar a «Mi cuenta» y comprar con él.
                $conocido = Cliente::factory()->create([
                    'nombre' => 'Comprador de prueba', 'email' => "comprador@{$slug}.test",
                    'password' => $hash, 'acepta_marketing' => true,
                ]);

                Cliente::factory()->count(self::CLIENTES_POR_TIENDA)->create(['password' => $hash])->push($conocido)->each(function (Cliente $cliente) use ($municipio) {
                    $direccion = new DireccionCliente([
                        'nombre_contacto' => $cliente->nombre,
                        'telefono' => $cliente->telefono,
                        'departamento_id' => $municipio->departamento_id,
                        'municipio_id' => $municipio->id,
                        'direccion' => fake()->numberBetween(1, 20).'a. avenida '.fake()->numberBetween(1, 40).'-'.fake()->numberBetween(1, 90),
                        'referencia' => fake()->randomElement(['Portón negro', 'Frente a la tienda de la esquina', 'Casa de dos niveles, color amarillo', null]),
                        'es_principal' => true,
                    ]);
                    $direccion->cliente()->associate($cliente);
                    $direccion->save();
                });
            });
        }

        $this->call([CatalogoSeeder::class, VitrinaSeeder::class, VentasSeeder::class]);
    }
}
