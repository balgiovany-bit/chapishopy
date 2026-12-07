<?php

namespace App\Servicios\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\MotivoFinImpersonacion;
use App\Models\AdministradorPlataforma;
use App\Models\Impersonacion;
use App\Models\Tienda;
use App\Multitienda\ContextoImpersonacion;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Plataforma\Excepciones\ImpersonacionNoPermitida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cambio de ámbito del administrador de plataforma hacia una tienda.
 *
 * No existe forma de consultar sin ámbito; existe esta: con motivo, caducidad
 * de 30 minutos, registro en impersonaciones y en la bitácora, y barra
 * visible en el panel mientras dura.
 */
class ServicioImpersonacion
{
    public const SESION = 'impersonacion_id';

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ContextoImpersonacion $contexto,
    ) {}

    /**
     * @throws ImpersonacionNoPermitida
     */
    public function iniciar(AdministradorPlataforma $administrador, Tienda $tienda, string $motivo, Request $request): Impersonacion
    {
        $dueno = $tienda->dueno()->where('activo', true)->first();

        if ($dueno === null) {
            throw new ImpersonacionNoPermitida('La tienda no tiene un dueño activo.');
        }

        $this->finalizarDeSesion($request, MotivoFinImpersonacion::FinalizadaPorAdministrador);

        $impersonacion = DB::transaction(function () use ($administrador, $tienda, $dueno, $motivo, $request) {
            $impersonacion = new Impersonacion([
                'motivo' => $motivo,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'iniciada_at' => now(),
                'expira_at' => now()->addMinutes(Impersonacion::MINUTOS_DURACION),
            ]);
            $impersonacion->administrador()->associate($administrador);
            $impersonacion->tienda()->associate($tienda);
            $impersonacion->usuario()->associate($dueno);
            $impersonacion->save();

            $this->auditoria->registrar(
                EventoAuditoria::ImpersonacionIniciada,
                $impersonacion,
                ['motivo' => $motivo, 'usuario_id' => $dueno->id],
                tiendaId: $tienda->id,
                actor: $administrador,
            );

            return $impersonacion;
        });

        // La sesión cambia de identificador, pero la anterior no se destruye:
        // otra pestaña puede tener en camino una petición con esa cookie, y si
        // la encuentra vacía el navegador se queda sin la plataforma. Se rota
        // antes de login(), que así solo destruye el identificador intermedio.
        $request->session()->regenerate();
        Auth::guard('web')->login($dueno);
        $request->session()->put(self::SESION, $impersonacion->id);

        return $impersonacion;
    }

    /**
     * La impersonación de la sesión si sigue vigente y es coherente con
     * quién está autenticado en cada guard; si no, null.
     */
    public function vigenteDeSesion(Request $request): ?Impersonacion
    {
        $id = $request->session()->get(self::SESION);

        if ($id === null) {
            return null;
        }

        $impersonacion = Impersonacion::with(['administrador:id,nombre,email', 'tienda:id,nombre,slug'])->find($id);

        $coherente = $impersonacion !== null
            && $impersonacion->estaVigente()
            && (int) Auth::guard('plataforma')->id() === (int) $impersonacion->administrador_id
            && (int) Auth::guard('web')->id() === (int) $impersonacion->usuario_id;

        return $coherente ? $impersonacion : null;
    }

    public function haySesionDeImpersonacion(Request $request): bool
    {
        return $request->session()->has(self::SESION);
    }

    /**
     * Cierra la impersonación de la sesión, si la hay: la marca finalizada,
     * cierra la sesión del guard web y deja intacta la de plataforma.
     */
    public function finalizarDeSesion(Request $request, MotivoFinImpersonacion $motivo): ?Impersonacion
    {
        $id = $request->session()->pull(self::SESION);

        if ($id === null) {
            return null;
        }

        $impersonacion = Impersonacion::find($id);

        if ($impersonacion !== null && $impersonacion->terminada_at === null) {
            // Si ya pasó la hora de caducidad, se registra como caducada sin
            // importar quién la cerró.
            if ($impersonacion->expira_at->isPast()) {
                $motivo = MotivoFinImpersonacion::Caducada;
            }

            $impersonacion->forceFill(['terminada_at' => now(), 'motivo_fin' => $motivo])->save();

            $this->auditoria->registrar(
                $motivo === MotivoFinImpersonacion::Caducada
                    ? EventoAuditoria::ImpersonacionCaducada
                    : EventoAuditoria::ImpersonacionFinalizada,
                $impersonacion,
                ['motivo_fin' => $motivo],
                tiendaId: $impersonacion->tienda_id,
                actor: $impersonacion->administrador()->first(),
            );
        }

        $this->contexto->limpiar();
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return $impersonacion;
    }
}
