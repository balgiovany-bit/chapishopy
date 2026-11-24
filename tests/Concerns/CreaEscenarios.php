<?php

namespace Tests\Concerns;

use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;

/**
 * Atajos para armar escenarios con varias tiendas. Un bug de aislamiento es
 * invisible con una sola, así que las pruebas siempre crean al menos dos.
 */
trait CreaEscenarios
{
    protected function crearTienda(array $atributos = []): Tienda
    {
        $tienda = Tienda::factory()->create($atributos);

        Suscripcion::factory()
            ->for($tienda)
            ->for(Plan::factory())
            ->create();

        return $tienda;
    }

    protected function crearDueno(?Tienda $tienda = null, bool $conDosFactores = true): User
    {
        $fabrica = User::factory()->for($tienda ?? $this->crearTienda())->dueno();

        return ($conDosFactores ? $fabrica->conDosFactores() : $fabrica)->create();
    }

    protected function crearEmpleado(Tienda $tienda, array $atributos = []): User
    {
        return User::factory()->for($tienda)->state(['rol' => RolUsuario::Empleado])->create($atributos);
    }

    /**
     * Ejecuta el callback dentro del ámbito de la tienda, como lo haría una
     * petición del panel. Los modelos operativos solo se crean así.
     *
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    protected function enTienda(Tienda $tienda, \Closure $callback): mixed
    {
        return app(ContextoTienda::class)->ejecutarEn($tienda, $callback);
    }

    protected function crearAdministrador(bool $conDosFactores = true): AdministradorPlataforma
    {
        $fabrica = AdministradorPlataforma::factory();

        return ($conDosFactores ? $fabrica->conDosFactores() : $fabrica)->create();
    }
}
