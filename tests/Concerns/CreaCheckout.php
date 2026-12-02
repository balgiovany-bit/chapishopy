<?php

namespace Tests\Concerns;

use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Models\Variante;
use App\Servicios\Pagos\ServicioCredencialesPasarela;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Escenarios de compra: ubicaciones, tarifas, puntos de retiro, cupones,
 * carritos llenos y el envío del formulario de checkout. Requiere
 * CreaEscenarios y CreaCatalogo.
 */
trait CreaCheckout
{
    protected ?Departamento $guatemala = null;

    protected ?Municipio $capital = null;

    protected ?Municipio $mixco = null;

    protected ?Departamento $peten = null;

    protected function crearUbicaciones(): void
    {
        $this->guatemala = Departamento::factory()->create(['nombre' => 'Guatemala', 'codigo' => '01']);
        $this->capital = Municipio::factory()->for($this->guatemala)->create(['nombre' => 'Guatemala']);
        $this->mixco = Municipio::factory()->for($this->guatemala)->create(['nombre' => 'Mixco']);
        $this->peten = Departamento::factory()->create(['nombre' => 'Petén', 'codigo' => '17']);
        Municipio::factory()->for($this->peten)->create(['nombre' => 'Flores']);
    }

    protected function crearTarifa(Tienda $tienda, Departamento $departamento, ?Municipio $municipio, string $costo, ?string $envioGratisDesde = null): TarifaEnvio
    {
        return $this->enTienda($tienda, function () use ($departamento, $municipio, $costo, $envioGratisDesde) {
            $tarifa = new TarifaEnvio(['costo' => $costo, 'dias_estimados' => 2, 'monto_envio_gratis' => $envioGratisDesde, 'activa' => true]);
            $tarifa->departamento()->associate($departamento);
            $tarifa->municipio()->associate($municipio);
            $tarifa->save();

            return $tarifa;
        });
    }

    protected function crearPuntoRetiro(Tienda $tienda, string $nombre = 'Bodega central'): PuntoRetiro
    {
        return $this->enTienda($tienda, function () use ($nombre) {
            $punto = new PuntoRetiro(['nombre' => $nombre, 'direccion' => '5a. avenida 10-20 zona 1', 'horario' => 'Lunes a viernes de 9 a 17', 'activo' => true]);
            $punto->departamento()->associate($this->guatemala);
            $punto->municipio()->associate($this->capital);
            $punto->save();

            return $punto;
        });
    }

    protected function crearCupon(Tienda $tienda, string $codigo, string $tipo, string $valor, array $extra = []): Cupon
    {
        return $this->enTienda($tienda, fn () => Cupon::create($extra + [
            'codigo' => $codigo,
            'tipo' => $tipo,
            'valor' => $valor,
            'inicia_at' => now()->subDay(),
            'activo' => true,
        ]));
    }

    protected function varianteDe(Producto $producto): Variante
    {
        return $this->enTienda($producto->tienda, fn () => Variante::where('producto_id', $producto->id)->orderBy('id')->firstOrFail());
    }

    /** Agrega al carrito como lo haría el comprador y devuelve el token de su cookie. */
    protected function llenarCarrito(Tienda $tienda, Variante $variante, int $cantidad = 1, ?string $token = null): string
    {
        $cookies = $token === null ? [] : ['carrito_'.$tienda->id => $token];

        $respuesta = $this->withCookies($cookies)->post(route('vitrina.carrito.agregar', ['tienda' => $tienda->slug]), [
            'variante_id' => $variante->id,
            'cantidad' => $cantidad,
        ])->assertSessionHasNoErrors();

        $this->defaultCookies = [];

        return $token ?? $respuesta->getCookie('carrito_'.$tienda->id)->getValue();
    }

    /** Datos válidos de checkout con envío a la capital. */
    protected function datosCheckout(array $cambios = []): array
    {
        return $cambios + [
            'llave_idempotencia' => (string) Str::uuid(),
            'nombre' => 'Ana López',
            'email' => 'ana@correo.test',
            'telefono' => '55551234',
            'metodo_entrega' => 'envio',
            'departamento_id' => $this->guatemala?->id,
            'municipio_id' => $this->capital?->id,
            'direccion' => '3a. calle 4-15 zona 10',
            'referencia' => 'Portón negro',
            'nit' => 'CF',
            'nombre_facturacion' => 'Consumidor final',
            'metodo_pago' => 'contra_entrega',
        ];
    }

    /** Habilita el pago por transferencia con sus instrucciones. */
    protected function habilitarTransferencia(Tienda $tienda, string $instrucciones = 'Banco Industrial, cuenta monetaria 123-456789-0 a nombre de la tienda.'): void
    {
        $this->enTienda($tienda, fn () => TiendaConfiguracion::updateOrCreate(
            ['clave' => 'pago_transferencia_instrucciones'],
            ['valor' => $instrucciones],
        ));
    }

    /** Credenciales del simulador de pasarela, verificadas y activas. Devuelve [credencial, secreto del webhook]. */
    protected function habilitarSimulador(Tienda $tienda): array
    {
        return $this->enTienda($tienda, function () use ($tienda) {
            $credencial = app(ServicioCredencialesPasarela::class)->guardar('simulador', 'pk_sim_'.Str::random(12), 'sk_sim_'.Str::random(24), $this->duenoDe($tienda));

            return [$credencial, $credencial->secreto_webhook];
        });
    }

    /**
     * Envía el checkout con la sesión del comprador del correo de $datos
     * (comprar exige cuenta): lo crea en la tienda, ya verificado, si no
     * existe. La sesión no queda puesta para las peticiones siguientes.
     */
    protected function pagar(Tienda $tienda, string $token, array $datos): TestResponse
    {
        $cliente = $this->compradorCon($tienda, $datos['email'] ?? 'ana@correo.test', $datos['nombre'] ?? 'Ana López');
        $guard = $this->app['auth']->guard('cliente');
        $guard->setUser($cliente);

        $respuesta = $this->withCookie('carrito_'.$tienda->id, $token)
            ->post(route('vitrina.checkout.store', ['tienda' => $tienda->slug]), $datos);
        $this->defaultCookies = [];
        $guard->forgetUser();

        return $respuesta;
    }

    /** Abre el checkout con la sesión del comprador de ese correo, como hace pagar(). */
    protected function verCheckout(Tienda $tienda, ?string $token, string $email = 'ana@correo.test'): TestResponse
    {
        $guard = $this->app['auth']->guard('cliente');
        $guard->setUser($this->compradorCon($tienda, $email));

        $respuesta = $this->withCookies($token === null ? [] : ['carrito_'.$tienda->id => $token])
            ->get(route('vitrina.checkout.show', ['tienda' => $tienda->slug]));
        $this->defaultCookies = [];
        $guard->forgetUser();

        return $respuesta;
    }

    /** El comprador de la tienda con ese correo, con cuenta verificada; lo crea si no existe. */
    protected function compradorCon(Tienda $tienda, string $email, string $nombre = 'Ana López'): Cliente
    {
        return $this->enTienda($tienda, function () use ($email, $nombre) {
            $cliente = Cliente::where('email', mb_strtolower($email))->first();

            // Recargado: la fábrica no llena todas las columnas y las vistas leen, por ejemplo, google_id.
            return $cliente ?? Cliente::factory()->create([
                'email' => mb_strtolower($email), 'nombre' => $nombre, 'telefono' => null, 'nit' => null, 'acepta_marketing' => false,
            ])->fresh();
        });
    }

    protected function pedidosDe(Tienda $tienda): Collection
    {
        return $this->enTienda($tienda, fn () => Pedido::with('items')->orderBy('id')->get());
    }
}
