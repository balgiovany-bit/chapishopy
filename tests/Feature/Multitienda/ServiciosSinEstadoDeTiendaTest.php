<?php

namespace Tests\Feature\Multitienda;

use App\Models\Tienda;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionNamedType;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Un servicio compartido (singleton) que guardara la tienda serviría a la
 * tienda equivocada en cuanto un proceso largo (worker de colas, Octane)
 * atienda a otra. Esta prueba falla si un servicio se registra como
 * compartido o si guarda una Tienda como estado: la tienda se recibe en cada
 * llamada o se lee del contexto vigente.
 */
class ServiciosSinEstadoDeTiendaTest extends TestCase
{
    /** @return list<class-string> */
    private function servicios(): array
    {
        $clases = [];

        foreach (Finder::create()->files()->in(app_path('Servicios'))->name('*.php') as $archivo) {
            $relativo = Str::of($archivo->getRelativePathname())->replace(['/', '\\'], '\\')->beforeLast('.php');
            $clase = 'App\\Servicios\\'.$relativo;

            if (class_exists($clase) || interface_exists($clase)) {
                $clases[] = $clase;
            }
        }

        $this->assertNotEmpty($clases);

        return $clases;
    }

    public function test_ningun_servicio_se_registra_como_compartido(): void
    {
        $compartidos = array_values(array_filter($this->servicios(), fn (string $clase) => $this->app->isShared($clase)));

        $this->assertSame([], $compartidos, 'Servicios registrados como singleton o scoped: '.implode(', ', $compartidos));
    }

    public function test_ningun_servicio_guarda_una_tienda_como_propiedad(): void
    {
        $conTienda = [];

        foreach ($this->servicios() as $clase) {
            foreach ((new ReflectionClass($clase))->getProperties() as $propiedad) {
                $tipo = $propiedad->getType();

                if (! $propiedad->isStatic() && $tipo instanceof ReflectionNamedType && is_a($tipo->getName(), Tienda::class, true)) {
                    $conTienda[] = $clase.'::$'.$propiedad->getName();
                }
            }
        }

        $this->assertSame([], $conTienda, 'Servicios que guardan una Tienda como estado: '.implode(', ', $conTienda));
    }

    public function test_cada_resolucion_construye_una_instancia_nueva(): void
    {
        foreach ($this->servicios() as $clase) {
            $reflexion = new ReflectionClass($clase);

            if (! $reflexion->isInstantiable() || ($reflexion->getConstructor()?->isPublic() === false)) {
                continue;
            }

            // Los objetos de valor con datos obligatorios no se resuelven del contenedor.
            if ($reflexion->getConstructor()?->getNumberOfRequiredParameters() > 0
                && collect($reflexion->getConstructor()->getParameters())->contains(fn ($p) => ! $p->getType() || $p->getType()->isBuiltin())) {
                continue;
            }

            $this->assertNotSame($this->app->make($clase), $this->app->make($clase), "{$clase} se resuelve compartido.");
        }
    }
}
