<?php

namespace Tests\Feature;

use App\Enums\CategoriaSolicitud;
use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Departamento;
use App\Models\DocumentoFiscal;
use App\Models\Marca;
use App\Models\Municipio;
use App\Models\Pagina;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Autenticacion\ServicioDosFactores;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Recorrido de todas las pantallas: con los datos de ejemplo (tres tiendas,
 * una por plan) más un pedido en cada etapa y una queja por tienda, entra a
 * cada ruta GET con nombre con cada papel que la usa (dueño, administrador y
 * empleado en el panel; plataforma; visitante y comprador en la vitrina) y
 * exige que ninguna responda 5xx. Un 403 o un 404 no es falla: aquí solo se
 * buscan errores. Encontró el 500 de las estadísticas de plataforma leídas de
 * la caché (05/12/2026), que las pruebas de cada módulo no veían porque
 * visitaban la página una sola vez.
 */
class RecorridoPantallasTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private const COMPRADOR = 'ana@correo.test';

    /** @var list<string> */
    private array $fallas = [];

    public function test_ninguna_pantalla_responde_con_error(): void
    {
        config(['app.debug' => false]);
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        // La tienda del plan Gratis ya está en su tope de productos y aquí se agregan.
        Plan::query()->update(['limite_productos' => null]);
        $this->guatemala = Departamento::query()->where('nombre', 'Guatemala')->firstOrFail();
        $this->capital = Municipio::query()->where('departamento_id', $this->guatemala->id)->where('nombre', 'Guatemala')->firstOrFail();

        $administrador = AdministradorPlataforma::query()->orderBy('id')->firstOrFail();
        $this->conDosFactores($administrador);

        $rutas = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn (Route $ruta) => in_array('GET', $ruta->methods(), true) && $ruta->getName() !== null);

        foreach (Tienda::query()->orderBy('id')->get() as $tienda) {
            $this->prepararTienda($tienda);
            $equipo = $this->enTienda($tienda, fn () => User::query()->get()->keyBy(fn (User $usuario) => $usuario->rol->value));
            $equipo->each(fn (User $usuario) => $this->conDosFactores($usuario));
            $comprador = $this->enTienda($tienda, fn () => Cliente::query()->where('email', self::COMPRADOR)->firstOrFail());

            foreach ($rutas as $ruta) {
                foreach ($this->urlsPara($ruta, $tienda) as $url) {
                    $nombre = (string) $ruta->getName();

                    if (str_starts_with($nombre, 'panel.')) {
                        foreach ([RolUsuario::Dueno, RolUsuario::Administrador, RolUsuario::Empleado] as $rol) {
                            $usuario = $equipo->get($rol->value);
                            $this->pedir($url, $nombre, $tienda, $rol->value, $usuario === null ? null : fn () => $this->actingAs($usuario->fresh(), 'web'));
                        }
                    } elseif (str_starts_with($nombre, 'plataforma.')) {
                        $this->pedir($url, $nombre, $tienda, 'plataforma', fn () => $this->actingAs($administrador->fresh(), 'plataforma'));
                    } else {
                        $this->pedir($url, $nombre, $tienda, 'visitante', null);
                        $this->pedir($url, $nombre, $tienda, 'comprador', fn () => $this->app['auth']->guard('cliente')->setUser($comprador->fresh()));
                    }
                }
            }
        }

        $this->assertSame([], $this->fallas, "Pantallas con error:\n".implode("\n", $this->fallas));
    }

    /** Los datos de ejemplo no traen pedidos: uno entregado, uno pagado, uno pendiente y una queja. */
    private function prepararTienda(Tienda $tienda): void
    {
        $this->pedidoEntregado($tienda);
        $this->pedidoPagado($tienda);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Pendiente '.$tienda->id, '50.00', 10));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout())->assertRedirect();
        $this->flushSession();

        $this->post(route('vitrina.quejas.store', ['tienda' => $tienda->slug]), [
            'nombre' => 'Ana López', 'email' => self::COMPRADOR, 'categoria' => CategoriaSolicitud::deComprador()[0]->value,
            'asunto' => 'Consulta del recorrido', 'mensaje' => 'Mensaje de prueba del recorrido de pantallas.',
        ])->assertRedirect();
        $this->flushSession();
    }

    private function conDosFactores(User|AdministradorPlataforma $cuenta): void
    {
        $cuenta->forceFill([
            'dos_factores_secreto' => app(ServicioDosFactores::class)->generarSecreto(),
            'dos_factores_codigos_recuperacion' => [],
            'dos_factores_confirmado_at' => now(),
        ])->save();
    }

    private function pedir(string $url, string $nombre, Tienda $tienda, string $papel, ?\Closure $entrar): void
    {
        foreach (['web', 'cliente', 'plataforma'] as $guard) {
            $this->app['auth']->guard($guard)->forgetUser();
        }
        $this->flushSession();
        $this->defaultCookies = [];
        if ($entrar !== null) {
            $entrar();
        }

        $estado = $this->get($url)->getStatusCode();
        if ($estado >= 500) {
            $this->fallas[] = "{$estado} {$nombre} ({$papel}, {$tienda->slug}) {$url}";
        }
    }

    /**
     * Una URL por combinación de parámetros; pedidos, uno por estado. Una ruta
     * cuyos parámetros no se pueden llenar con los datos (enlaces con huella o
     * token, o registros que el recorrido no crea) no se visita.
     *
     * @return list<string>
     */
    private function urlsPara(Route $ruta, Tienda $tienda): array
    {
        $firmada = collect($ruta->gatherMiddleware())->contains(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'signed'));
        $clases = [];
        foreach ($ruta->signatureParameters(['subClass' => UrlRoutable::class]) as $parametro) {
            $clases[$parametro->getName()] = $parametro->getType()?->getName();
        }

        $combinaciones = [[]];
        foreach ($ruta->parameterNames() as $nombre) {
            $valores = $this->valoresPara($ruta, $nombre, $clases[$nombre] ?? null, $tienda);
            if ($valores === []) {
                return [];
            }
            $combinaciones = array_merge(...array_map(
                fn (array $combinacion) => array_map(fn ($valor) => $combinacion + [$nombre => $valor], $valores),
                $combinaciones,
            ));
        }

        return array_map(fn (array $parametros) => $firmada
            ? URL::temporarySignedRoute((string) $ruta->getName(), now()->addHour(), $parametros)
            : route((string) $ruta->getName(), $parametros), $combinaciones);
    }

    /** @return list<string|int> */
    private function valoresPara(Route $ruta, string $nombre, ?string $clase, Tienda $tienda): array
    {
        $primero = function (string $modelo, string $campo) use ($tienda): array {
            $valor = $this->enTienda($tienda, fn () => $modelo::query()->orderBy('id')->value($campo));

            return $valor === null ? [] : [$valor];
        };
        $porEstado = fn (string $campo) => $this->enTienda($tienda, fn () => Pedido::query()->orderBy('id')->get(['id', 'tienda_id', 'numero', 'estado'])
            ->unique(fn (Pedido $pedido) => $pedido->estado->value)->pluck($campo)->all());

        if ($nombre === 'tienda') {
            return $clase === Tienda::class ? [$tienda->{$ruta->bindingFieldFor($nombre) ?? $tienda->getRouteKeyName()}] : [$tienda->slug];
        }
        if ($nombre === 'numero') {
            return $porEstado('numero');
        }
        if ($nombre === 'pedido' && $clase === Pedido::class) {
            return $porEstado('id');
        }
        if ($nombre === 'ancho') {
            return [480];
        }
        if ($clase !== null && is_subclass_of($clase, UrlRoutable::class)) {
            return $primero($clase, $ruta->bindingFieldFor($nombre) ?? (new $clase)->getRouteKeyName());
        }

        return match ($nombre) {
            'categoria' => $primero(Categoria::class, 'slug'),
            'marca' => $primero(Marca::class, 'slug'),
            'producto' => $primero(Producto::class, 'slug'),
            'pagina' => $primero(Pagina::class, 'slug'),
            'solicitud' => $primero(SolicitudSoporte::class, 'id'),
            'documento' => $primero(DocumentoFiscal::class, 'id'),
            default => [],
        };
    }
}
