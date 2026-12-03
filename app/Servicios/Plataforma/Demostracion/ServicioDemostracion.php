<?php

namespace App\Servicios\Plataforma\Demostracion;

use App\Enums\EstadoPedido;
use App\Enums\EstadoResena;
use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\DocumentoFiscal;
use App\Models\Municipio;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Rules\NitGuatemala;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use App\Servicios\Pedidos\ServicioPedidos;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioResenas;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Las tres tiendas de demostración (decisión del usuario, 02/12/2026). La
 * aplicación se vende vacía; para una demostración, el superadministrador las
 * carga una vez y quedan ocultas (suspendidas, fuera del directorio). Su
 * botón las muestra u oculta, y entra como dueño por impersonación.
 *
 * Todo se crea con los servicios de siempre (catálogo, checkout, estados,
 * reseñas), así que la tienda tiene movimientos reales: stock descontado,
 * facturas, bitácora. Sin Faker: los datos son fijos (DatosDemostracion).
 * Nadie entra con contraseña a estas cuentas: la del dueño es aleatoria.
 */
class ServicioDemostracion
{
    public const MOTIVO = 'Demostración comercial de Chapishopy.';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly PreparadorTiendaDemostracion $preparador,
        private readonly ServicioTiendas $tiendas,
        private readonly ServicioAuditoria $auditoria,
        private readonly AparienciaDemostracion $aparienciaGuardada,
    ) {}

    /** @return Collection<int, Tienda> */
    public function tiendas(): Collection
    {
        return Tienda::whereIn('slug', DatosDemostracion::slugs())->orderBy('id')->get(['id', 'nombre', 'slug', 'estado']);
    }

    public function cargada(): bool
    {
        return $this->tiendas()->count() === count(DatosDemostracion::TIENDAS);
    }

    public function visible(): bool
    {
        $tiendas = $this->tiendas();

        return $tiendas->isNotEmpty() && $tiendas->every(fn (Tienda $tienda) => $tienda->estado === EstadoTienda::Activa);
    }

    /**
     * Carga las que falten. Una tienda ya existente con ese enlace no se toca:
     * volver a correrlo no duplica nada.
     */
    public function cargar(?AdministradorPlataforma $quien = null): void
    {
        $planes = Plan::orderBy('orden')->get();
        $creadas = [];

        foreach (DatosDemostracion::TIENDAS as $slug => $datos) {
            if (Tienda::where('slug', $slug)->exists()) {
                continue;
            }

            // Toda la tienda o nada: si algo falla a medias, el siguiente intento la crea de cero.
            $tienda = DB::transaction(function () use ($slug, $datos, $planes) {
                $tienda = $this->crearTienda($slug, $datos, $planes);
                $this->contexto->ejecutarEn($tienda, fn () => $this->llenar($tienda, $datos[8]));

                return $tienda;
            });
            // Con la apariencia que el usuario dejó en local, si la guardó (demo:guardar-apariencia).
            $this->aparienciaGuardada->aplicar($tienda);
            $creadas[] = $slug;
        }

        if ($creadas !== []) {
            $this->auditoria->registrar(EventoAuditoria::DemostracionCargada, null, ['tiendas' => $creadas], actor: $quien, guard: $quien ? 'plataforma' : null);
        }
    }

    /** Las muestra (activas, en el directorio) o las oculta (suspendidas). Queda en la bitácora de cada una. */
    public function mostrar(bool $visible): void
    {
        $estado = $visible ? EstadoTienda::Activa : EstadoTienda::Suspendida;

        Tienda::whereIn('slug', DatosDemostracion::slugs())->orderBy('id')->get()
            ->each(fn (Tienda $tienda) => $this->tiendas->cambiarEstado($tienda, $estado, self::MOTIVO));
    }

    /** @param  array<int, mixed>  $datos */
    private function crearTienda(string $slug, array $datos, Collection $planes): Tienda
    {
        [$nombre, $municipioNombre, $rubro, $latitud, $longitud, $regimen, , , $orden, $baseNit] = $datos;
        $municipio = Municipio::where('nombre', $municipioNombre)->firstOrFail();

        $tienda = new Tienda;
        $tienda->forceFill([
            'nombre' => $nombre,
            'slug' => $slug,
            'rubro' => $rubro,
            'estado' => EstadoTienda::Suspendida,
            'email' => "contacto@{$slug}.test",
            'telefono' => '2'.substr($baseNit, 1, 7),
            'nit' => $baseNit.NitGuatemala::verificadorDe($baseNit),
            'regimen_fiscal' => $regimen,
            'departamento_id' => $municipio->departamento_id,
            'municipio_id' => $municipio->id,
            'direccion' => ($orden + 1).'a. calle '.($orden + 3).'-'.($orden + 10),
            'latitud' => $latitud,
            'longitud' => $longitud,
        ])->save();

        $plan = $planes[$orden % max(1, $planes->count())];
        $suscripcion = new Suscripcion;
        $suscripcion->forceFill([
            'tienda_id' => $tienda->id,
            'plan_id' => $plan->id,
            'estado' => EstadoSuscripcion::Activa,
            'inicia_at' => now()->subDays(90),
            'termina_at' => $plan->esGratuito() ? null : now()->addDays(30),
        ])->save();

        $dueno = $this->cuenta($tienda, 'Dueño de '.$nombre, "dueno@{$slug}.test", RolUsuario::Dueno);
        $this->cuenta($tienda, 'Vendedor de '.$nombre, "ventas@{$slug}.test", RolUsuario::Empleado, $dueno);

        return $tienda->refresh();
    }

    private function cuenta(Tienda $tienda, string $nombre, string $email, RolUsuario $rol, ?User $invitadoPor = null): User
    {
        $usuario = new User;
        $usuario->forceFill([
            'tienda_id' => $tienda->id,
            'name' => $nombre,
            'email' => $email,
            // Nadie entra con contraseña: se opera por impersonación.
            'password' => Hash::make(Str::password(40)),
            'rol' => $rol,
            'activo' => true,
            'email_verified_at' => now()->subDays(90),
            'invitacion_aceptada_at' => now()->subDays(90),
            'invitado_por' => $invitadoPor?->id,
        ])->save();

        return $usuario;
    }

    private function llenar(Tienda $tienda, int $indice): void
    {
        $dueno = $tienda->dueno()->firstOrFail();

        $this->preparador->catalogo($tienda, $dueno);
        $this->preparador->vitrina($tienda, $indice);
        $this->preparador->ventas($tienda);

        $clientes = $this->clientes($tienda);
        $entregados = $this->historial($tienda, $clientes, $dueno);
        $this->resenas($entregados);
    }

    /** @return list<Cliente> */
    private function clientes(Tienda $tienda): array
    {
        $municipio = $tienda->municipio()->firstOrFail();

        return array_map(function (array $datos) use ($municipio) {
            [$nombre, $telefono, $promociones] = $datos;

            $cliente = new Cliente([
                'nombre' => $nombre,
                'email' => Str::slug($nombre, '.').'@correo.test',
                'password' => Hash::make(Str::password(40)),
                'telefono' => $telefono,
                'acepta_marketing' => $promociones,
            ]);
            $cliente->forceFill(['email_verified_at' => now()->subDays(60)])->save();

            $direccion = new DireccionCliente([
                'nombre_contacto' => $nombre,
                'telefono' => $telefono,
                'departamento_id' => $municipio->departamento_id,
                'municipio_id' => $municipio->id,
                'direccion' => (strlen($nombre) % 9 + 1).'a. avenida '.(strlen($telefono) + 4).'-'.(int) substr($telefono, -2),
                'referencia' => 'Portón negro',
                'es_principal' => true,
            ]);
            $direccion->cliente()->associate($cliente);
            $direccion->save();

            return $cliente;
        }, DatosDemostracion::CLIENTES);
    }

    /**
     * Los pedidos de DatosDemostracion::PEDIDOS, comprados con el checkout de
     * siempre y llevados por sus estados como lo haría la tienda. Después se
     * les pone la fecha de cuando ocurrieron.
     *
     * @param  list<Cliente>  $clientes
     * @return list<Pedido> los entregados, para sus reseñas
     */
    private function historial(Tienda $tienda, array $clientes, User $dueno): array
    {
        // Los productos sin opciones que se venden en línea, en el orden del catálogo.
        $simples = array_column(DatosDemostracion::CATALOGOS[$tienda->slug]['productos'] ?? [], 0);
        $vendibles = Producto::whereIn('nombre', $simples)->where('solo_vitrina', false)->orderBy('id')->pluck('id')->all();
        $municipio = $tienda->municipio()->firstOrFail();
        $entregados = [];

        foreach (DatosDemostracion::PEDIDOS as $numero => [$dias, $comprador, $renglones, $metodo, $final]) {
            $cliente = $clientes[$comprador % count($clientes)];

            $token = null;
            foreach ($renglones as [$producto, $cantidad]) {
                $variante = Variante::where('producto_id', $vendibles[$producto % count($vendibles)])->orderBy('id')->firstOrFail();
                $token = app(ServicioCarrito::class)->agregar($token, $variante->id, $cantidad);
            }

            $pedido = app(ServicioPedidos::class)->crearDesdeCarrito($token, [
                'llave_idempotencia' => (string) Str::uuid(),
                'nombre' => $cliente->nombre,
                'telefono' => $cliente->telefono,
                'metodo_entrega' => 'envio',
                'departamento_id' => $municipio->departamento_id,
                'municipio_id' => $municipio->id,
                'direccion' => '5a. avenida 12-34 zona 1',
                'referencia' => 'Portón negro',
                'punto_retiro_id' => null,
                'nit' => 'CF',
                'nombre_facturacion' => $cliente->nombre,
                'cupon' => null,
                'notas' => null,
                'metodo_pago' => $metodo,
                'latitud' => null,
                'longitud' => null,
            ], $cliente);

            $this->llevarA($pedido, EstadoPedido::from($final), $metodo, $dueno, $numero);
            $this->fechar($pedido->refresh(), now()->subDays($dias)->setTime(9 + $numero % 8, 15 * ($numero % 4)));

            if ($final === EstadoPedido::Entregado->value) {
                $entregados[] = $pedido;
            }
        }

        return $entregados;
    }

    private function llevarA(Pedido $pedido, EstadoPedido $final, string $metodo, User $dueno, int $numero): void
    {
        $estados = app(ServicioEstadosPedido::class);

        if ($final === EstadoPedido::Cancelado) {
            $estados->cambiar($pedido, EstadoPedido::Cancelado, $dueno, 'El comprador ya no lo necesitaba.');

            return;
        }

        $camino = $metodo === 'transferencia'
            ? [EstadoPedido::Pagado, EstadoPedido::EnPreparacion, EstadoPedido::EnRuta, EstadoPedido::Entregado]
            : [EstadoPedido::EnPreparacion, EstadoPedido::EnRuta, EstadoPedido::Entregado];

        foreach ($camino as $estado) {
            if ($final === EstadoPedido::Pendiente) {
                return;
            }

            $esRuta = $estado === EstadoPedido::EnRuta;
            $pedido = $estados->cambiar($pedido, $estado, $dueno, null, $esRuta ? 'Cargo Expreso' : null, $esRuta ? 'CE'.(482100 + $numero) : null);

            if ($estado === $final) {
                return;
            }
        }
    }

    /** El pedido y su historia ocurrieron hace días: cada cambio de estado, unas horas después del anterior. */
    private function fechar(Pedido $pedido, CarbonInterface $momento): void
    {
        Pedido::withoutTimestamps(fn () => $pedido->forceFill(['created_at' => $momento, 'updated_at' => $momento])->save());

        PedidoEstado::where('pedido_id', $pedido->id)->orderBy('id')->get()->each(function (PedidoEstado $estado, int $paso) use ($momento) {
            $cuando = $momento->copy()->addHours($paso * 7);
            PedidoEstado::withoutTimestamps(fn () => $estado->forceFill(['created_at' => $cuando])->save());
        });

        DocumentoFiscal::where('pedido_id', $pedido->id)->get()->each(function (DocumentoFiscal $documento) use ($momento) {
            DocumentoFiscal::withoutTimestamps(fn () => $documento->forceFill(['created_at' => $momento->copy()->addDay()])->save());
        });
    }

    /** @param  list<Pedido>  $entregados */
    private function resenas(array $entregados): void
    {
        $servicio = app(ServicioResenas::class);

        foreach (array_slice($entregados, 0, count(DatosDemostracion::RESENAS)) as $indice => $pedido) {
            [$estrellas, $comentario, $respuesta] = DatosDemostracion::RESENAS[$indice];
            $producto = Variante::whereKey($pedido->items()->orderBy('id')->value('variante_id'))->value('producto_id');

            $resena = $servicio->crearDesdePedido($pedido, (int) $producto, $estrellas, $comentario);
            $servicio->moderar($resena, EstadoResena::Aprobada);

            if ($respuesta !== null) {
                $servicio->responder($resena, $respuesta);
            }
        }
    }
}
