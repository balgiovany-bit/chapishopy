<?php

namespace App\Servicios\Notificaciones;

use App\Enums\CategoriaSolicitud;
use App\Enums\RolPlataforma;
use App\Enums\TipoNotificacion;
use App\Models\AdministradorPlataforma;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Variante;
use App\Notifications\AvisoInterno;
use App\Servicios\Catalogo\ServicioAvisoStock;
use App\Servicios\Dinero;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Decide quién recibe cada aviso de la campanita y lo guarda. Se llama desde
 * los servicios donde ocurre el hecho, dentro de su transacción: si el hecho
 * se revierte, el aviso también. La tienda solo avisa a su propia gente.
 */
class ServicioNotificaciones
{
    public function __construct(private readonly ServicioAvisoStock $avisoStock) {}

    public function pedidoNuevo(Pedido $pedido): void
    {
        $pedido->loadMissing('cliente:id,nombre');

        $this->avisarTienda($pedido->tienda_id, null, new AvisoInterno(
            TipoNotificacion::PedidoNuevo,
            "Pedido #{$pedido->numero} de {$pedido->cliente?->nombre} por ".Dinero::formatear($pedido->total).'.',
            'panel.pedidos.show',
            ['pedido' => $pedido->id],
        ));
    }

    public function comprobantePorValidar(Pedido $pedido): void
    {
        $this->avisarTienda($pedido->tienda_id, null, new AvisoInterno(
            TipoNotificacion::ComprobantePorValidar,
            "El comprador del pedido #{$pedido->numero} subió su comprobante de transferencia.",
            'panel.pedidos.show',
            ['pedido' => $pedido->id],
        ));
    }

    /**
     * Pedido contra entrega que nadie atiende: una sola vez por pedido. El
     * aviso guardado es la marca de «ya se avisó», así que correr la tarea
     * otra vez no lo repite. Devuelve si avisó.
     */
    public function contraEntregaSinAtender(Pedido $pedido, int $dias): bool
    {
        $yaAvisado = User::where('tienda_id', $pedido->tienda_id)
            ->whereHas('notifications', fn ($aviso) => $aviso
                ->where('data->tipo', TipoNotificacion::ContraEntregaSinAtender->value)
                ->where('data->parametros->pedido', $pedido->id))
            ->exists();

        if ($yaAvisado) {
            return false;
        }

        $pedido->loadMissing('cliente:id,nombre');

        $this->avisarTienda($pedido->tienda_id, null, new AvisoInterno(
            TipoNotificacion::ContraEntregaSinAtender,
            "El pedido #{$pedido->numero} de {$pedido->cliente?->nombre} (contra entrega) lleva más de {$dias} días sin atenderse y aparta su stock. Prepárelo o cancélelo.",
            'panel.pedidos.show',
            ['pedido' => $pedido->id],
        ));

        return true;
    }

    /**
     * Solo al cruzar hacia abajo el mínimo de la tienda (con 0, al agotarse):
     * no se repite con cada venta posterior.
     */
    public function stockBajo(Variante $variante, int $antes, int $despues): void
    {
        $umbral = $this->avisoStock->minimo();

        if ($despues > $umbral || $antes <= $umbral) {
            return;
        }

        $variante->loadMissing(['producto:id,nombre', 'valores']);
        $nombre = $variante->producto?->nombre.($variante->descripcion() === 'Única' ? '' : ' ('.$variante->descripcion().')');
        $texto = $despues === 0 ? "Se agotó {$nombre}." : "Quedan {$despues} de {$nombre}.";

        $this->avisarTienda($variante->tienda_id, fn (User $usuario) => $usuario->gestionaCatalogo(), new AvisoInterno(
            TipoNotificacion::StockBajo,
            $texto,
            'panel.productos.edit',
            ['producto' => $variante->producto_id],
        ));
    }

    public function facturaRechazada(DocumentoFiscal $documento): void
    {
        $documento->loadMissing('pedido:id,numero');

        $this->avisarTienda($documento->tienda_id, fn (User $usuario) => $usuario->gestionaCatalogo(), new AvisoInterno(
            TipoNotificacion::FacturaRechazada,
            "No se pudo certificar la factura del pedido #{$documento->pedido?->numero}. Revise el motivo y reintente.",
            'panel.pedidos.show',
            ['pedido' => $documento->pedido_id],
        ));
    }

    /** A quien abrió la solicitud desde el panel; si ya no está activo, al dueño. */
    public function respuestaSoporte(SolicitudSoporte $solicitud): void
    {
        if ($solicitud->origen !== 'comercio') {
            return;
        }

        $tienda = Tienda::find($solicitud->tienda_id);
        $destinatario = $tienda?->usuarios()->where('activo', true)->find($solicitud->usuario_id)
            ?? $tienda?->dueno()->where('activo', true)->first();

        $destinatario?->notify(new AvisoInterno(
            TipoNotificacion::RespuestaSoporte,
            "Soporte respondió «{$solicitud->asunto}».",
            'panel.soporte.show',
            ['solicitud' => $solicitud->id],
        ));
    }

    /** Queja nueva o mensaje de un comprador: a quienes pueden responderla en su tienda (dueño y administradores). */
    public function quejaComprador(SolicitudSoporte $solicitud, bool $nueva): void
    {
        if ($solicitud->origen !== 'comprador') {
            return;
        }

        $numero = $solicitud->pedido_id ? Pedido::whereKey($solicitud->pedido_id)->where('tienda_id', $solicitud->tienda_id)->value('numero') : null;
        $texto = match (true) {
            ! $nueva => "{$solicitud->nombre_contacto} respondió en «{$solicitud->asunto}».",
            $solicitud->categoria === CategoriaSolicitud::Devolucion && $numero !== null => "{$solicitud->nombre_contacto} pidió una devolución del pedido #{$numero}: «{$solicitud->asunto}».",
            default => "{$solicitud->nombre_contacto} presentó una queja: «{$solicitud->asunto}».",
        };

        $this->avisarTienda($solicitud->tienda_id, fn (User $usuario) => $usuario->gestionaCatalogo(), new AvisoInterno(
            TipoNotificacion::QuejaComprador,
            $texto,
            'panel.soporte.show',
            ['solicitud' => $solicitud->id],
        ));
    }

    public function tiendaNueva(Tienda $tienda): void
    {
        Notification::send($this->equipoCon(RolPlataforma::TIENDAS), new AvisoInterno(
            TipoNotificacion::TiendaNueva,
            "{$tienda->nombre} se registró y está configurando su tienda.",
            'plataforma.tiendas.show',
            ['tienda' => $tienda->id],
        ));
    }

    /** Solicitud nueva o mensaje del comercio o del comprador: a quien la atiende o, sin asignar, a todo soporte. */
    public function solicitudSoporte(SolicitudSoporte $solicitud, bool $nueva): void
    {
        $asignado = $solicitud->asignada_a ? AdministradorPlataforma::find($solicitud->asignada_a) : null;
        $destinatarios = $asignado?->puede(RolPlataforma::SOPORTE) ? collect([$asignado]) : $this->equipoCon(RolPlataforma::SOPORTE);
        $tienda = Tienda::whereKey($solicitud->tienda_id)->value('nombre');

        Notification::send($destinatarios, new AvisoInterno(
            TipoNotificacion::SolicitudSoporte,
            ($nueva ? 'Nueva solicitud' : 'Respuesta nueva')." de {$tienda}: «{$solicitud->asunto}».",
            'plataforma.soporte.show',
            ['solicitud' => $solicitud->id],
        ));
    }

    /** @param  (\Closure(User): bool)|null  $filtro */
    private function avisarTienda(int $tiendaId, ?\Closure $filtro, AvisoInterno $aviso): void
    {
        $usuarios = User::where('tienda_id', $tiendaId)->where('activo', true)->get();

        Notification::send($filtro ? $usuarios->filter($filtro) : $usuarios, $aviso);
    }

    /** @return Collection<int, AdministradorPlataforma> */
    private function equipoCon(string $permiso): Collection
    {
        return AdministradorPlataforma::where('activo', true)->get()->filter(fn ($miembro) => $miembro->puede($permiso))->values();
    }
}
