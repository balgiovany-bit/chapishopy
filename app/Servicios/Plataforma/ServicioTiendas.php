<?php

namespace App\Servicios\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alta y ciclo de vida de las tiendas. Crear una tienda es crear también su
 * dueño y su suscripción, todo en una sola transacción.
 */
class ServicioTiendas
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    /**
     * Alta hecha por un administrador de plataforma. El dueño recibe por
     * correo un enlace para definir su contraseña.
     *
     * @param  array{nombre_tienda: string, slug: string, plan_id: int, nombre_dueno: string, email_dueno: string, telefono?: ?string}  $datos
     */
    public function crearDesdePlataforma(array $datos): Tienda
    {
        $plan = Plan::where('activo', true)->findOrFail($datos['plan_id']);

        [$tienda, $dueno] = $this->crear($datos, $plan, Str::password(40), EventoAuditoria::TiendaCreada);

        $token = Password::broker('users')->createToken($dueno);
        $dueno->notify(new EnlaceDefinirContrasena($token, esInvitacion: true));

        return $tienda;
    }

    /**
     * Registro público: el comercio elige su contraseña y queda en el plan de
     * registro configurado.
     *
     * @param  array{nombre_tienda: string, slug: string, nombre_dueno: string, email_dueno: string, password: string, telefono?: ?string}  $datos
     * @return array{0: Tienda, 1: User}
     */
    public function registrar(array $datos): array
    {
        $plan = Plan::where('activo', true)->where('codigo', config('plataforma.plan_registro'))->firstOrFail();

        return $this->crear($datos, $plan, $datos['password'], EventoAuditoria::TiendaRegistrada);
    }

    public function cambiarEstado(Tienda $tienda, EstadoTienda $estado, string $motivo): void
    {
        $anterior = $tienda->estado;

        if ($anterior === $estado) {
            return;
        }

        $tienda->forceFill(['estado' => $estado])->save();

        $this->auditoria->registrar(
            EventoAuditoria::TiendaEstadoCambiado,
            $tienda,
            ['anterior' => $anterior, 'nuevo' => $estado, 'motivo' => $motivo],
            tiendaId: $tienda->id,
        );
    }

    /**
     * Cambios de datos generales hechos desde el panel. La tienda es siempre la
     * del contexto, nunca una indicada por la petición.
     *
     * @param  array{nombre: string, correo_contacto: ?string, telefono: ?string}  $datos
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
    private function crear(array $datos, Plan $plan, string $password, EventoAuditoria $evento): array
    {
        try {
            return DB::transaction(function () use ($datos, $plan, $password, $evento) {
                $tienda = Tienda::create([
                    'nombre' => $datos['nombre_tienda'],
                    'slug' => $datos['slug'],
                    'correo_contacto' => $datos['email_dueno'],
                    'telefono' => $datos['telefono'] ?? null,
                ]);

                $dueno = new User([
                    'nombre' => $datos['nombre_dueno'],
                    'email' => $datos['email_dueno'],
                    'password' => $password,
                ]);
                $dueno->rol = RolUsuario::Dueno;
                $dueno->tienda()->associate($tienda);
                $dueno->save();

                $suscripcion = new Suscripcion($this->periodoInicial($plan));
                $suscripcion->tienda()->associate($tienda);
                $suscripcion->plan()->associate($plan);
                $suscripcion->save();

                $this->auditoria->registrar(
                    $evento,
                    $tienda,
                    ['slug' => $tienda->slug, 'plan' => $plan->codigo, 'dueno_id' => $dueno->id],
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

    private function periodoInicial(Plan $plan): array
    {
        if ($plan->dias_prueba > 0) {
            return [
                'estado' => EstadoSuscripcion::Prueba,
                'inicia_en' => now(),
                'vence_en' => now()->addDays($plan->dias_prueba),
            ];
        }

        return [
            'estado' => EstadoSuscripcion::Activa,
            'inicia_en' => now(),
            'vence_en' => now()->addMonth(),
        ];
    }
}
