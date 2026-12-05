<?php

namespace App\Servicios\Plataforma;

use App\Enums\CategoriaSolicitud;
use App\Enums\EstadoSolicitud;
use App\Enums\EventoAuditoria;
use App\Enums\PrioridadSolicitud;
use App\Enums\RolPlataforma;
use App\Enums\TipoCorreo;
use App\Models\AdministradorPlataforma;
use App\Models\Cliente;
use App\Models\MensajeSoporte;
use App\Models\Pedido;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Correos\ServicioCorreos;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Centro de soporte y quejas. Reglas:
 * - La tienda de una solicitud la fija quien la crea desde su contexto, nunca
 *   la petición.
 * - Un mensaje público del equipo deja la solicitud "esperando respuesta"; uno
 *   de la tienda o del comprador la reabre. En una queja de comprador, la
 *   tienda también responde: su mensaje la deja esperando al comprador. Las
 *   notas internas no cambian nada y no las ve nadie fuera del equipo.
 * - En una queja de comprador, la tienda recibe aviso de cada mensaje del
 *   comprador, y el comprador recibe por correo cada respuesta pública.
 * - Una solicitud cerrada no recibe más mensajes.
 * - Solo se asigna a miembros activos que pueden atender soporte.
 */
class ServicioSoporte
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    /** @param  array{categoria: string, asunto: string, mensaje: string}  $datos */
    public function abrirDesdeComercio(Tienda $tienda, User $usuario, array $datos): SolicitudSoporte
    {
        return $this->abrir($tienda, 'comercio', [
            'categoria' => $datos['categoria'],
            'asunto' => $datos['asunto'],
            'nombre_contacto' => $usuario->name,
            'email_contacto' => $usuario->email,
        ], $datos['mensaje'], usuario: $usuario);
    }

    /**
     * @param  array{nombre: string, email: string, categoria: string, asunto: string, mensaje: string, pedido_numero?: ?string}  $datos
     *
     * @throws ValidationException si el número de pedido no es de esta tienda
     */
    public function abrirDesdeComprador(Tienda $tienda, ?Cliente $cliente, array $datos): SolicitudSoporte
    {
        $pedido = null;
        if (filled($datos['pedido_numero'] ?? null)) {
            // Pedido tiene ámbito de tienda: un número de otra tienda simplemente no existe aquí.
            $pedido = Pedido::where('numero', (int) $datos['pedido_numero'])->first(['id', 'tienda_id', 'numero']);
            if ($pedido === null || $pedido->tienda_id !== $tienda->id) {
                throw ValidationException::withMessages(['pedido_numero' => 'No encontramos ese número de pedido en esta tienda.']);
            }
        }

        return $this->abrir($tienda, 'comprador', [
            'categoria' => $datos['categoria'],
            'asunto' => $datos['asunto'],
            'nombre_contacto' => $datos['nombre'],
            'email_contacto' => $datos['email'],
        ], $datos['mensaje'], cliente: $cliente, pedido: $pedido);
    }

    /** @throws ValidationException si la solicitud está cerrada */
    public function responder(SolicitudSoporte $solicitud, string $autorTipo, ?int $autorId, string $autorNombre, string $cuerpo, bool $interno = false): void
    {
        DB::transaction(function () use ($solicitud, $autorTipo, $autorId, $autorNombre, $cuerpo, $interno) {
            $solicitud = SolicitudSoporte::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            if ($solicitud->estado === EstadoSolicitud::Cerrada) {
                throw ValidationException::withMessages(['mensaje' => 'Esta solicitud está cerrada y ya no recibe mensajes.']);
            }

            $interno = $interno && $autorTipo === 'plataforma';
            $mensaje = $this->agregarMensaje($solicitud, $autorTipo, $autorId, $autorNombre, $cuerpo, $interno);

            if (! $interno) {
                $respondeAlComprador = $solicitud->origen === 'comprador' && $autorTipo !== 'comprador';

                $solicitud->estado = $autorTipo === 'plataforma' || $respondeAlComprador ? EstadoSolicitud::EsperandoRespuesta : EstadoSolicitud::Abierta;
                $solicitud->ultima_actividad_at = now();
                $solicitud->save();

                if ($autorTipo === 'plataforma') {
                    $this->notificaciones->respuestaSoporte($solicitud);
                } else {
                    $this->notificaciones->solicitudSoporte($solicitud, nueva: false);
                }

                if ($autorTipo === 'comprador') {
                    $this->notificaciones->quejaComprador($solicitud, nueva: false);
                }

                if ($respondeAlComprador) {
                    ServicioCorreos::encolar(TipoCorreo::QuejaRespondida, $solicitud->tienda_id, $mensaje->id);
                }
            }

            $this->auditoria->registrar(EventoAuditoria::SolicitudRespondida, $solicitud, [
                'autor' => $autorTipo, 'interno' => $interno, 'tienda' => $solicitud->tienda_id,
            ], tiendaId: $solicitud->tienda_id);
        });
    }

    /**
     * @param  array{estado: string, prioridad: string, asignada_a?: int|string|null}  $datos
     *
     * @throws ValidationException si se asigna a quien no puede atender
     */
    public function actualizar(SolicitudSoporte $solicitud, array $datos): void
    {
        $asignada = filled($datos['asignada_a'] ?? null) ? (int) $datos['asignada_a'] : null;

        if ($asignada !== null) {
            $miembro = AdministradorPlataforma::find($asignada);
            if ($miembro === null || ! $miembro->puede(RolPlataforma::SOPORTE)) {
                throw ValidationException::withMessages(['asignada_a' => 'Solo se asigna a alguien activo con rol de soporte o superadministrador.']);
            }
        }

        $estado = EstadoSolicitud::from($datos['estado']);
        $solicitud->forceFill([
            'estado' => $estado,
            'prioridad' => PrioridadSolicitud::from($datos['prioridad']),
            'asignada_a' => $asignada,
            'resuelta_at' => in_array($estado, [EstadoSolicitud::Resuelta, EstadoSolicitud::Cerrada], true) ? ($solicitud->resuelta_at ?? now()) : null,
        ]);
        $cambios = array_keys($solicitud->getDirty());
        $solicitud->save();

        if ($cambios !== []) {
            $this->auditoria->registrar(EventoAuditoria::SolicitudActualizada, $solicitud, ['campos' => $cambios, 'estado' => $estado->value], tiendaId: $solicitud->tienda_id);
        }
    }

    /**
     * Bandeja del equipo, con filtros ya validados. Sin estado: todas menos las cerradas.
     *
     * @param  array{buscar?: ?string, estado?: ?string, categoria?: ?string, origen?: ?string, asignada?: ?string}  $filtros
     */
    public function bandeja(array $filtros, AdministradorPlataforma $yo): LengthAwarePaginator
    {
        $estado = EstadoSolicitud::tryFrom((string) ($filtros['estado'] ?? ''));
        $texto = $filtros['buscar'] ?? null;

        return SolicitudSoporte::query()
            ->with(['tienda:id,nombre,slug', 'asignado:id,nombre'])
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->when(($filtros['estado'] ?? null) === null, fn ($q) => $q->where('estado', '!=', EstadoSolicitud::Cerrada))
            ->when($filtros['categoria'] ?? null, fn ($q, string $categoria) => $q->where('categoria', $categoria))
            ->when($filtros['origen'] ?? null, fn ($q, string $origen) => $q->where('origen', $origen))
            ->when(($filtros['asignada'] ?? null) === 'mias', fn ($q) => $q->where('asignada_a', $yo->id))
            ->when(($filtros['asignada'] ?? null) === 'sin', fn ($q) => $q->whereNull('asignada_a'))
            ->when($texto, fn ($q) => $q->where(fn ($s) => $s
                ->where('asunto', 'like', "%{$texto}%")
                ->orWhere('email_contacto', 'like', "%{$texto}%")
                ->orWhereHas('tienda', fn ($t) => $t->where('nombre', 'like', "%{$texto}%"))))
            ->orderByDesc('ultima_actividad_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }

    public function pendientesSinAsignar(): int
    {
        return SolicitudSoporte::whereNull('asignada_a')->whereIn('estado', [EstadoSolicitud::Abierta, EstadoSolicitud::EnProceso])->count();
    }

    private function abrir(Tienda $tienda, string $origen, array $campos, string $mensaje, ?User $usuario = null, ?Cliente $cliente = null, ?Pedido $pedido = null): SolicitudSoporte
    {
        return DB::transaction(function () use ($tienda, $origen, $campos, $mensaje, $usuario, $cliente, $pedido) {
            $solicitud = new SolicitudSoporte($campos);
            $solicitud->forceFill([
                'tienda_id' => $tienda->id,
                'origen' => $origen,
                'categoria' => CategoriaSolicitud::from($campos['categoria']),
                'estado' => EstadoSolicitud::Abierta,
                'prioridad' => PrioridadSolicitud::Normal,
                'usuario_id' => $usuario?->id,
                'cliente_id' => $cliente?->id,
                'pedido_id' => $pedido?->id,
                'ultima_actividad_at' => now(),
            ])->save();

            $this->agregarMensaje($solicitud, $origen, $usuario?->id ?? $cliente?->id, $campos['nombre_contacto'], $mensaje, false);

            $this->auditoria->registrar(EventoAuditoria::SolicitudCreada, $solicitud, [
                'origen' => $origen, 'categoria' => $solicitud->categoria->value,
            ], tiendaId: $tienda->id);

            $this->notificaciones->solicitudSoporte($solicitud, nueva: true);
            $this->notificaciones->quejaComprador($solicitud, nueva: true);

            // El enlace por correo solo a una cuenta con ese mismo correo: el formulario
            // es público y no debe servir para escribirle a cualquier dirección.
            if ($origen === 'comprador' && $cliente !== null && mb_strtolower((string) $cliente->email) === mb_strtolower($campos['email_contacto'])) {
                ServicioCorreos::encolar(TipoCorreo::QuejaRecibida, $tienda->id, $solicitud->id);
            }

            return $solicitud;
        });
    }

    private function agregarMensaje(SolicitudSoporte $solicitud, string $autorTipo, ?int $autorId, string $autorNombre, string $cuerpo, bool $interno): MensajeSoporte
    {
        $mensaje = new MensajeSoporte(['cuerpo' => $cuerpo]);
        $mensaje->forceFill([
            'solicitud_id' => $solicitud->id,
            'autor_tipo' => $autorTipo,
            'autor_id' => $autorId,
            'autor_nombre' => mb_substr($autorNombre, 0, 120),
            'interno' => $interno,
        ])->save();

        return $mensaje;
    }
}
