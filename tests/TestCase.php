<?php

namespace Tests;

use App\Servicios\Pagos\AlmacenComprobantes;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no dependen de haber compilado los recursos con Vite.
        $this->withoutVite();

        // Los comprobantes siempre van a su disco privado, también en pruebas.
        Storage::fake(AlmacenComprobantes::DISCO);

        // Llave de cifrado de pasarela generada en cada corrida: ninguna llave,
        // ni siquiera de pruebas, queda escrita en el repositorio.
        config(['pasarela.llave_cifrado' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    /**
     * Cada petición de prueba empieza sin tienda activa ni impersonación, como
     * en producción. Sin esto, el contexto de una petición anterior seguiría
     * vivo y ocultaría errores de orden de middleware.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        // Laravel guarda el controlador en la ruta: sin esto, la segunda
        // petición reutilizaría servicios con el contexto de la primera. En
        // producción cada petición construye el suyo (Octane hace lo mismo).
        foreach ($this->app['router']->getRoutes() as $ruta) {
            $ruta->flushController();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
