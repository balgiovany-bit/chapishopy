<?php

namespace App\Servicios\Correos;

use App\Enums\EstadoCampana;
use App\Enums\EstadoEnvioCampana;
use App\Enums\EventoAuditoria;
use App\Enums\FuncionPlan;
use App\Jobs\EnviarPruebaCampana;
use App\Jobs\ProcesarCampana;
use App\Mail\CampanaPromocional;
use App\Models\Campana;
use App\Models\CampanaEnvio;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Excepciones\ReglaCampana;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Campañas por correo de la tienda activa. Se escriben en borrador, se prueban
 * enviándolas a uno mismo y se envían una sola vez, por la cola y en lotes.
 *
 * Reglas: solo a compradores que aceptaron promociones y confirmaron el correo
 * (se vuelve a comprobar justo antes de cada envío); cada destinatario como
 * mucho una vez (llave única y renglón reservado antes de enviar); tope diario
 * de toda la plataforma, porque todas las tiendas comparten la cuenta de correo.
 */
class ServicioCampanas
{
    public const DESTINOS = ['portada', 'productos', 'categoria'];

    private const LLAVE_TOPE = 'campanas:correos-del-dia';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioLimitesPlan $limites,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    public function disponible(Tienda $tienda): bool
    {
        return in_array(FuncionPlan::CampanasCorreo, $this->limites->funcionesDe($tienda), true);
    }

    /** Compradores de la tienda activa a quienes hoy se les puede escribir. */
    public function destinatarios(): int
    {
        return Cliente::aceptanPromociones()->count();
    }

    /** Campañas que la tienda activa empezó a enviar en el mes en curso (hora de Guatemala). */
    public function enviadasEsteMes(): int
    {
        $inicio = Carbon::now(config('app.zona_horaria_visual'))->startOfMonth()->utc();

        return Campana::where('enviada_at', '>=', $inicio)->count();
    }

    /**
     * @param  array{asunto: string, titulo: string, mensaje: string, boton_texto: ?string, boton_destino: string, categoria_id: ?int}  $datos
     *
     * @throws ReglaCampana
     */
    public function guardar(?Campana $campana, array $datos, User $autor): Campana
    {
        $this->exigirPlan();

        if ($campana !== null && ! $campana->editable()) {
            throw new ReglaCampana('Esta campaña ya se envió y no se puede cambiar.');
        }

        if ($datos['boton_destino'] === 'categoria') {
            // La categoría se busca con el ámbito de la tienda: una ajena no existe aquí.
            if (Categoria::whereKey((int) ($datos['categoria_id'] ?? 0))->doesntExist()) {
                throw new ReglaCampana('Elija una categoría de su tienda.', 'categoria_id');
            }
        } else {
            $datos['categoria_id'] = null;
        }

        $campana ??= new Campana;
        $campana->fill($datos);
        if (! $campana->exists) {
            $campana->forceFill(['creada_por' => $autor->id, 'estado' => EstadoCampana::Borrador]);
        }
        $campana->save();

        return $campana;
    }

    /** La envía solo a quien la escribe, con el mismo diseño, para revisarla antes. Por la cola. */
    public function enviarPrueba(Campana $campana, User $actor): void
    {
        EnviarPruebaCampana::dispatch($this->contexto->id(), $campana->id, $actor->id)->afterCommit();
    }

    /** @throws ReglaCampana */
    public function enviar(Campana $campana, User $actor): void
    {
        $tienda = $this->contexto->tienda();

        DB::transaction(function () use ($tienda, $campana, $actor) {
            // La tienda primero y después la campaña, siempre en ese orden: serializa los envíos del mes.
            Tienda::whereKey($tienda->id)->lockForUpdate()->first();
            $campana = Campana::whereKey($campana->id)->lockForUpdate()->firstOrFail();

            $this->exigirPlan();

            if (! $campana->editable()) {
                throw new ReglaCampana('Esta campaña ya se envió.');
            }

            $porMes = (int) config('plataforma.campanas.por_mes');
            if ($this->enviadasEsteMes() >= $porMes) {
                throw new ReglaCampana("Su tienda ya envió {$porMes} campañas este mes. Podrá enviar más el mes que viene.");
            }

            $total = $this->destinatarios();
            if ($total === 0) {
                throw new ReglaCampana('Todavía no hay compradores que hayan aceptado promociones y confirmado su correo.');
            }

            $campana->forceFill([
                'estado' => EstadoCampana::Enviando,
                'enviada_por' => $actor->id,
                'enviada_at' => now(),
            ])->save();

            // La lista se congela ahora. insertOrIgnore con la llave única: nadie queda dos veces.
            Cliente::aceptanPromociones()->select(['id', 'email'])->chunkById(500, function ($clientes) use ($tienda, $campana) {
                $ahora = now();
                CampanaEnvio::query()->insertOrIgnore($clientes->map(fn (Cliente $cliente) => [
                    'tienda_id' => $tienda->id,
                    'campana_id' => $campana->id,
                    'cliente_id' => $cliente->id,
                    'email' => $cliente->email,
                    'estado' => EstadoEnvioCampana::Pendiente->value,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ])->all());
            });

            $this->auditoria->registrar(EventoAuditoria::CampanaEnviada, $campana, ['destinatarios' => $total, 'asunto' => $campana->asunto]);

            ProcesarCampana::dispatch($tienda->id, $campana->id)->afterCommit();
        });
    }

    /**
     * Envía el siguiente lote de la campaña. Devuelve en cuántos segundos debe
     * seguir el trabajo, o null si ya no queda nada.
     */
    public function procesarLote(int $campanaId): ?int
    {
        $tienda = $this->contexto->tienda();
        $campana = Campana::find($campanaId);

        if ($campana === null || $campana->estado !== EstadoCampana::Enviando) {
            return null;
        }

        $tope = (int) config('plataforma.campanas.tope_diario');
        $pendientes = CampanaEnvio::where('campana_id', $campana->id)
            ->where('estado', EstadoEnvioCampana::Pendiente)
            ->orderBy('id')
            ->limit((int) config('plataforma.campanas.lote'))
            ->get(['id', 'cliente_id']);

        foreach ($pendientes as $envio) {
            if (RateLimiter::tooManyAttempts(self::LLAVE_TOPE, $tope)) {
                return max(60, RateLimiter::availableIn(self::LLAVE_TOPE));
            }

            $cliente = Cliente::aceptanPromociones()->find($envio->cliente_id);
            $estado = $cliente === null ? EstadoEnvioCampana::Omitido : EstadoEnvioCampana::Enviado;

            // Se reserva el renglón antes de enviar: si dos trabajos coinciden, solo uno lo toma.
            $reservado = CampanaEnvio::whereKey($envio->id)
                ->where('estado', EstadoEnvioCampana::Pendiente)
                ->update(['estado' => $estado, 'enviado_at' => $cliente === null ? null : now()]);

            if ($reservado !== 1 || $cliente === null) {
                continue;
            }

            RateLimiter::hit(self::LLAVE_TOPE, 86400);

            try {
                Mail::to($cliente->email)->send(new CampanaPromocional(
                    $tienda, $campana, $this->enlaceBoton($tienda, $campana), $cliente->nombre, $this->enlaceBaja($tienda, $cliente),
                ));
            } catch (Throwable $error) {
                // No se reintenta: un reintento a ciegas podría repetir el correo.
                report($error);
                CampanaEnvio::whereKey($envio->id)->update(['estado' => EstadoEnvioCampana::Fallido]);
            }
        }

        if (CampanaEnvio::where('campana_id', $campana->id)->where('estado', EstadoEnvioCampana::Pendiente)->exists()) {
            return 5;
        }

        $campana->forceFill(['estado' => EstadoCampana::Enviada, 'terminada_at' => now()])->save();

        return null;
    }

    /** El correo de prueba: igual al real, a quien lo pide y sin enlace de baja. */
    public function correoDePrueba(Campana $campana, User $actor): CampanaPromocional
    {
        return new CampanaPromocional($this->contexto->tienda(), $campana, $this->enlaceBoton($this->contexto->tienda(), $campana), $actor->name, null);
    }

    public function enlaceBoton(Tienda $tienda, Campana $campana): string
    {
        $categoria = $campana->boton_destino === 'categoria' ? $campana->categoria : null;

        return match (true) {
            $categoria !== null => route('vitrina.categoria', ['tienda' => $tienda->slug, 'categoria' => $categoria->slug]),
            $campana->boton_destino === 'productos' => route('vitrina.catalogo', ['tienda' => $tienda->slug]),
            default => route('vitrina.portada', ['tienda' => $tienda->slug]),
        };
    }

    /** Sin caducidad: el enlace de baja tiene que servir aunque el correo se abra meses después. */
    public function enlaceBaja(Tienda $tienda, Cliente $cliente): string
    {
        return URL::signedRoute('vitrina.promociones.baja', ['tienda' => $tienda->slug, 'cliente' => $cliente->id]);
    }

    /** @throws ReglaCampana */
    private function exigirPlan(): void
    {
        if (! $this->disponible($this->contexto->tienda())) {
            throw new ReglaCampana('Las campañas por correo están disponibles en los planes de pago.');
        }
    }
}
