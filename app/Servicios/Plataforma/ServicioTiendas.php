<?php

namespace App\Servicios\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Enums\FuncionPlan;
use App\Enums\RolUsuario;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Notifications\EnlaceDefinirContrasena;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioCamposProducto;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use App\Servicios\Panel\ServicioAsistenteInicio;
use App\Servicios\Panel\ServicioPuestaEnMarcha;
use App\Servicios\ServicioContadores;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\CacheVitrina;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alta y ciclo de vida de las tiendas. Crear una tienda es crear también su
 * dueño, su apariencia y su suscripción, todo en una sola transacción.
 */
class ServicioTiendas
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ContextoTienda $contexto,
        private readonly ServicioPuestaEnMarcha $puestaEnMarcha,
        private readonly ServicioLimitesPlan $limites,
        private readonly CacheVitrina $cacheVitrina,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    /**
     * Alta hecha por un administrador de plataforma. El dueño recibe por
     * correo un enlace para definir su contraseña.
     *
     * @param  array{nombre_tienda: string, slug: string, plan_id: int, nombre_dueno: string, email_dueno: string, telefono?: ?string}  $datos
     */
    public function crearDesdePlataforma(array $datos): Tienda
    {
        $plan = Plan::where('activo', true)->findOrFail($datos['plan_id']);

        [$tienda, $dueno] = $this->crear($datos, $plan, Str::password(40), EventoAuditoria::TiendaCreada, invitacionAceptada: false);

        $token = Password::broker('users')->createToken($dueno);
        $dueno->notify(new EnlaceDefinirContrasena($token, esInvitacion: true));

        return $tienda;
    }

    /**
     * Registro público: el comercio elige su contraseña y queda en el plan de
     * registro configurado.
     *
     * El enlace no lo escribe el comercio: sale de su nombre. Cambiarlo por uno
     * propio es una función de los planes de pago (cambiarEnlace).
     *
     * @param  array{nombre_tienda: string, nombre_dueno: string, email_dueno: string, password: string, rubro: string, telefono?: ?string}  $datos
     * @return array{0: Tienda, 1: User}
     */
    public function registrar(array $datos): array
    {
        $plan = Plan::where('activo', true)->where('slug', config('plataforma.plan_registro'))->firstOrFail();
        $datos['slug'] = $this->enlaceDisponible($datos['nombre_tienda']);

        $creadas = $this->crear($datos, $plan, $datos['password'], EventoAuditoria::TiendaRegistrada, invitacionAceptada: true);
        $this->notificaciones->tiendaNueva($creadas[0]);

        return $creadas;
    }

    /**
     * El enlace estándar: el nombre en minúsculas, sin tildes ni espacios. Si
     * ya lo usa otra tienda o está reservado, se le agrega -2, -3…
     */
    public function enlaceDisponible(string $nombre): string
    {
        $base = Str::slug(Str::limit($nombre, 55, ''));
        $base = rtrim(Str::limit(strlen($base) >= 3 ? $base : 'tienda', 55, ''), '-');
        $reservados = config('plataforma.slugs_reservados');

        for ($i = 1; $i <= 50; $i++) {
            $candidato = $i === 1 ? $base : "{$base}-{$i}";
            if (! in_array($candidato, $reservados, true) && ! Tienda::where('slug', $candidato)->exists()) {
                return $candidato;
            }
        }

        return $base.'-'.Str::lower(Str::random(4));
    }

    /**
     * Enlace propio, elegido por el comercio. Solo con un plan que lo incluya;
     * el anterior deja de funcionar en ese momento.
     *
     * @throws ReglaContenido
     */
    public function cambiarEnlace(Tienda $tienda, string $slug): void
    {
        if (! in_array(FuncionPlan::EnlacePropio, $this->limites->funcionesDe($tienda), true)) {
            throw new ReglaContenido('Su plan usa el enlace que sale del nombre de la tienda. Para elegir uno propio, cambie a un plan de pago.');
        }

        $anterior = $tienda->slug;
        if ($anterior === $slug) {
            return;
        }

        try {
            $tienda->forceFill(['slug' => $slug])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Esa dirección la acaba de tomar otra tienda. Elija otra.']);
        }

        $this->cacheVitrina->invalidar($tienda->id);
        $this->auditoria->registrar(EventoAuditoria::TiendaActualizada, $tienda, ['campos' => ['slug'], 'anterior' => $anterior, 'nuevo' => $slug], tiendaId: $tienda->id);
    }

    public function cambiarEstado(Tienda $tienda, EstadoTienda $estado, string $motivo): void
    {
        $anterior = $tienda->estado;

        if ($anterior === $estado) {
            return;
        }

        $tienda->forceFill(['estado' => $estado])->save();

        // Una tienda que abre deja atrás la puesta en marcha: si después se oculta, no vuelve a tener candados.
        if ($estado === EstadoTienda::Activa) {
            $this->contexto->ejecutarEn($tienda, fn () => TiendaConfiguracion::updateOrCreate(
                ['clave' => ServicioAsistenteInicio::CLAVE],
                ['valor' => ServicioAsistenteInicio::TERMINADO],
            ));
        }

        $this->auditoria->registrar(
            EventoAuditoria::TiendaEstadoCambiado,
            $tienda,
            ['anterior' => $anterior, 'nuevo' => $estado, 'motivo' => $motivo],
            tiendaId: $tienda->id,
        );
    }

    /**
     * Borradores abandonados: sin pedidos y sin cambios en la tienda ni en sus
     * productos en los últimos $dias días. Solo los encuentra; retirarlos
     * sigue siendo decisión de la plataforma (suspender con motivo y retirar).
     * Pedidos y productos se consultan dentro del ámbito de cada tienda.
     *
     * @return Collection<int, Tienda>
     */
    public function borradoresInactivos(int $dias): Collection
    {
        $limite = now()->subDays($dias);

        return Tienda::query()
            ->where('estado', EstadoTienda::Borrador)
            ->where('created_at', '<', $limite)
            ->where('updated_at', '<', $limite)
            ->orderBy('id')
            ->get(['id', 'slug', 'nombre', 'estado', 'created_at', 'updated_at'])
            ->filter(fn (Tienda $tienda) => $this->contexto->ejecutarEn($tienda, fn () => Pedido::doesntExist()
                && Producto::withTrashed()->where('updated_at', '>=', $limite)->doesntExist()))
            ->values();
    }

    /**
     * Retira una tienda que ya no se usa: borrado lógico (deleted_at), nunca
     * físico. Desaparece de la vitrina, del panel y de los listados; sus
     * pedidos, facturas y bitácora quedan. Solo una tienda suspendida: primero
     * se suspende, con su motivo, y después se retira.
     *
     * @throws ReglaContenido
     */
    public function retirar(Tienda $tienda, string $motivo): void
    {
        if (! $tienda->estaSuspendida()) {
            throw new ReglaContenido("La tienda {$tienda->slug} no está suspendida: suspéndala antes de retirarla.");
        }

        DB::transaction(function () use ($tienda, $motivo) {
            $this->auditoria->registrar(EventoAuditoria::TiendaRetirada, $tienda, ['motivo' => $motivo, 'slug' => $tienda->slug], tiendaId: $tienda->id);
            $tienda->delete();
        });

        $this->cacheVitrina->invalidar($tienda->id);
    }

    /**
     * El dueño abre su vitrina. Solo desde borrador (una suspendida la
     * reactiva la plataforma) y con lo esencial listo: tipo de tienda, datos
     * fiscales y de contacto, al menos un producto, envíos y cobros.
     *
     * @throws ReglaContenido
     */
    public function publicarDesdePanel(Tienda $tienda): void
    {
        if ($tienda->estado !== EstadoTienda::Borrador) {
            throw new ReglaContenido($tienda->estaSuspendida()
                ? 'La tienda está suspendida por la plataforma; comuníquese con soporte.'
                : 'La tienda ya está publicada.');
        }

        $faltan = $this->contexto->ejecutarEn($tienda, fn () => $this->puestaEnMarcha->faltantesParaAbrir($tienda));

        if ($faltan !== []) {
            throw new ReglaContenido('Antes de abrir su tienda falta: '.implode('; ', $faltan).'.');
        }

        $this->cambiarEstado($tienda, EstadoTienda::Activa, 'Publicada por el comercio desde su panel.');
    }

    /** El dueño cierra su vitrina temporalmente: vuelve a borrador. */
    public function ocultarDesdePanel(Tienda $tienda): void
    {
        if ($tienda->estado !== EstadoTienda::Activa) {
            throw new ReglaContenido('Solo se puede ocultar una tienda publicada.');
        }

        $this->cambiarEstado($tienda, EstadoTienda::Borrador, 'Ocultada por el comercio desde su panel.');
    }

    /**
     * El cobro de la suscripción está simulado: la plataforma cambia plan o
     * estado a mano. Cada cambio es una fila nueva; la anterior queda en el
     * historial.
     */
    public function cambiarSuscripcion(Tienda $tienda, Plan $plan, EstadoSuscripcion $estado, string $motivo): Suscripcion
    {
        return DB::transaction(function () use ($tienda, $plan, $estado, $motivo) {
            $anterior = Suscripcion::where('tienda_id', $tienda->id)->latest('id')->lockForUpdate()->first();

            if ($anterior !== null && ($anterior->termina_at === null || $anterior->termina_at->isFuture())) {
                $anterior->forceFill(['termina_at' => now()])->save();
            }

            $suscripcion = new Suscripcion($this->periodo($plan, $estado) + ['motivo' => $motivo]);
            $suscripcion->tienda()->associate($tienda);
            $suscripcion->plan()->associate($plan);
            $suscripcion->save();

            $this->auditoria->registrar(
                EventoAuditoria::SuscripcionCambiada,
                $suscripcion,
                [
                    'plan_anterior' => $anterior?->plan_id,
                    'plan' => $plan->slug,
                    'estado_anterior' => $anterior?->estado,
                    'estado' => $estado,
                    'motivo' => $motivo,
                ],
                tiendaId: $tienda->id,
            );

            return $suscripcion;
        });
    }

    /**
     * Cambios de datos generales hechos desde el panel. La tienda es siempre la
     * del contexto, nunca una indicada por la petición.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarDatos(Tienda $tienda, array $datos): void
    {
        $tienda->fill($datos);
        $cambios = array_keys($tienda->getDirty());

        if ($cambios === []) {
            return;
        }

        $tienda->save();

        $this->auditoria->registrar(EventoAuditoria::TiendaActualizada, $tienda, ['campos' => $cambios], tiendaId: $tienda->id);
    }

    /**
     * @return array{0: Tienda, 1: User}
     */
    private function crear(array $datos, Plan $plan, string $password, EventoAuditoria $evento, bool $invitacionAceptada): array
    {
        try {
            return DB::transaction(function () use ($datos, $plan, $password, $evento, $invitacionAceptada) {
                // Nace en borrador: la vitrina no es pública hasta que se active.
                $tienda = Tienda::create([
                    'nombre' => $datos['nombre_tienda'],
                    'slug' => $datos['slug'],
                    'email' => $datos['email_dueno'],
                    'telefono' => $datos['telefono'] ?? null,
                    'rubro' => $datos['rubro'] ?? null,
                ]);

                $dueno = new User([
                    'name' => $datos['nombre_dueno'],
                    'email' => $datos['email_dueno'],
                    'password' => $password,
                ]);
                $dueno->rol = RolUsuario::Dueno;
                $dueno->invitacion_aceptada_at = $invitacionAceptada ? now() : null;
                $dueno->tienda()->associate($tienda);
                $dueno->save();

                // La apariencia es un modelo operativo: se crea dentro del ámbito de la tienda nueva.
                $this->contexto->ejecutarEn($tienda, function () use ($tienda) {
                    TiendaApariencia::create([]);
                    app(ServicioContadores::class)->asegurar();
                    // Los datos básicos de producto de su tipo de tienda, listos desde el primer día.
                    app(ServicioCamposProducto::class)->asegurarBasicos($tienda);
                });

                $suscripcion = new Suscripcion($this->periodo($plan, $this->estadoInicial($plan)));
                $suscripcion->tienda()->associate($tienda);
                $suscripcion->plan()->associate($plan);
                $suscripcion->save();

                $this->auditoria->registrar(
                    $evento,
                    $tienda,
                    ['slug' => $tienda->slug, 'plan' => $plan->slug, 'dueno_id' => $dueno->id],
                    tiendaId: $tienda->id,
                );

                return [$tienda, $dueno];
            });
        } catch (UniqueConstraintViolationException) {
            // La validación ya lo revisa; esto cubre la carrera entre dos altas
            // simultáneas con el mismo slug o correo.
            throw ValidationException::withMessages([
                'slug' => 'Esa dirección o ese correo acaban de ser registrados. Intente con otro.',
            ]);
        }
    }

    /** Un plan de paga empieza en prueba; el gratuito, activo y sin fecha de fin. */
    private function estadoInicial(Plan $plan): EstadoSuscripcion
    {
        return $plan->esGratuito() ? EstadoSuscripcion::Activa : EstadoSuscripcion::Prueba;
    }

    private function periodo(Plan $plan, EstadoSuscripcion $estado): array
    {
        $periodo = ['estado' => $estado, 'inicia_at' => now()];

        return $periodo + match ($estado) {
            EstadoSuscripcion::Prueba => [
                'prueba_hasta' => $fin = now()->addDays((int) config('plataforma.dias_prueba')),
                'termina_at' => $fin,
            ],
            EstadoSuscripcion::Activa => ['termina_at' => $plan->esGratuito() ? null : now()->addMonth()],
            EstadoSuscripcion::Cancelada => ['termina_at' => now(), 'cancelada_at' => now()],
            default => ['termina_at' => now()],
        };
    }
}
