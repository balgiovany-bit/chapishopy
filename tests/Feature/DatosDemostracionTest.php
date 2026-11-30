<?php

namespace Tests\Feature;

use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use Database\Factories\UserFactory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * Los datos de demostración se siembran en una VM pública y el repositorio
 * también es público: fuera de desarrollo, ninguna cuenta sembrada puede
 * aceptar la contraseña de prueba, y la cuenta de plataforma no se siembra
 * (se crea con plataforma:crear-administrador).
 */
class DatosDemostracionTest extends TestCase
{
    use RefreshDatabase;

    private const CONTRASENA_DEMO = 'Demo-Propia-Larga-2026';

    private function enEntornoDemo(?string $contrasena): void
    {
        $this->app['env'] = 'demo';
        config(['plataforma.demo_contrasena' => $contrasena]);
    }

    public function test_fuera_de_desarrollo_se_niega_a_sembrar_sin_contrasena_propia(): void
    {
        foreach ([null, '', 'corta-1', UserFactory::CONTRASENA] as $contrasena) {
            $this->enEntornoDemo($contrasena);

            $rechazo = null;
            try {
                $this->seed(DatabaseSeeder::class);
            } catch (RuntimeException $e) {
                $rechazo = $e->getMessage();
            }

            $this->assertNotNull($rechazo, 'Sembró con la contraseña '.var_export($contrasena, true));
            $this->assertStringContainsString('DEMO_CONTRASENA', $rechazo);
            $this->assertSame(0, Tienda::count());
        }
    }

    public function test_en_demostracion_no_hay_cuenta_de_plataforma_ni_contrasena_publica(): void
    {
        $this->enEntornoDemo(self::CONTRASENA_DEMO);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, AdministradorPlataforma::count());

        $usuarios = User::all();
        $this->assertGreaterThan(0, $usuarios->count());
        foreach ($usuarios as $usuario) {
            $this->assertFalse(Hash::check(UserFactory::CONTRASENA, $usuario->password), $usuario->email);
            $this->assertTrue(Hash::check(self::CONTRASENA_DEMO, $usuario->password), $usuario->email);
        }

        $clientes = 0;
        foreach (Tienda::all() as $tienda) {
            app(ContextoTienda::class)->ejecutarEn($tienda, function () use (&$clientes) {
                foreach (Cliente::all() as $cliente) {
                    $this->assertFalse(Hash::check(UserFactory::CONTRASENA, $cliente->password), $cliente->email);
                    $clientes++;
                }
            });
        }
        $this->assertGreaterThan(0, $clientes);
    }
}
