<?php

namespace App\Servicios\Fiscal;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EventoAuditoria;
use App\Enums\RegimenFiscal;
use App\Enums\TipoCorreo;
use App\Enums\TipoDte;
use App\Jobs\CertificarDocumentoFiscal;
use App\Models\Devolucion;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Correos\ServicioCorreos;
use App\Servicios\Excepciones\ReglaFiscal;
use App\Servicios\Fiscal\Certificacion\Certificador;
use App\Servicios\Fiscal\Certificacion\ErrorCertificacion;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use App\Servicios\ServicioContadores;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/**
 * Documentos fiscales de la tienda activa, siempre desde la cola, nunca
 * dentro de una petición web.
 *
 * 1. preparar: crea el documento en "pendiente" con su número y sus montos,
 *    en una transacción. Los índices únicos (pedido_id, principal) y
 *    devolucion_id hacen que un trabajo repetido o simultáneo encuentre el
 *    existente en vez de emitir dos veces; el número se toma en la misma
 *    transacción, sin huecos.
 * 2. certificar: arma el XML, lo certifica y lo guarda. Si falla, el
 *    documento queda en "error" con su número; el reintento lo conserva.
 *
 * Una factura certificada no se edita: la corrige una nota de crédito (NCRE),
 * por una devolución aprobada o por la cancelación del pedido.
 */
class ServicioDocumentosFiscales
{
    private const ERROR_PASAJERO = 'El certificador no respondió. La emisión se reintentará automáticamente.';

    private const MOTIVO_CANCELACION = 'Anulación por cancelación del pedido';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioContadores $contadores,
        private readonly CalculadoraFiscal $calculadora,
        private readonly GeneradorXmlDte $generador,
        private readonly Certificador $certificador,
        private readonly ServicioDatosFiscales $datosFiscales,
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    /** Prepara y certifica la factura de un pedido pagado. No hace nada si el pedido no se pagó. */
    public function emitirParaPedido(Pedido $pedido): ?DocumentoFiscal
    {
        if (! $pedido->estado->fuePagado()) {
            return null;
        }

        $documento = $this->preparar($pedido);

        if ($documento->estado !== EstadoDocumentoFiscal::Certificado && $documento->estado !== EstadoDocumentoFiscal::Anulado) {
            $this->certificar($documento);
        }

        return $documento->refresh();
    }

    public function preparar(Pedido $pedido): DocumentoFiscal
    {
        $existente = fn () => DocumentoFiscal::where('pedido_id', $pedido->id)->where('principal', 1)->first();

        if ($documento = $existente()) {
            return $documento;
        }

        try {
            return DB::transaction(function () use ($pedido) {
                $regimen = $this->contexto->tienda()->regimen_fiscal;
                $ahora = now();
                $calculo = $this->calcular($pedido, $regimen, $ahora);

                return $this->crear($pedido, $regimen->tipoDte(), $regimen, $calculo, $pedido->nit_facturacion, $pedido->nombre_facturacion, $ahora, [
                    'principal' => 1,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Otro trabajo lo creó al mismo tiempo: la transacción se revirtió entera, número incluido.
            return $existente() ?? throw new LogicException('Documento fiscal duplicado que no se encuentra.');
        }
    }

    /**
     * NCRE por una devolución que se está aprobando. Se llama dentro de la
     * transacción de la aprobación; el índice único devolucion_id impide una
     * segunda nota para la misma devolución.
     *
     * @throws ReglaFiscal si el pedido no tiene su factura certificada
     */
    public function prepararNotaDeDevolucion(Devolucion $devolucion): DocumentoFiscal
    {
        if ($existente = DocumentoFiscal::where('devolucion_id', $devolucion->id)->first()) {
            return $existente;
        }

        $factura = $this->facturaCertificada($devolucion->pedido);
        $ahora = now();
        $calculo = $this->calcularNota($factura, $devolucion, $ahora);

        return $this->crear($devolucion->pedido, TipoDte::Ncre, $factura->regimen, $calculo, $factura->nit_receptor, $factura->nombre_receptor, $ahora, [
            'devolucion_id' => $devolucion->id,
            'documento_origen_id' => $factura->id,
        ]);
    }

    /**
     * El pedido se canceló. Si su factura ya estaba certificada, se emite una
     * NCRE por el total; si todavía no lo estaba, se anula y no se certifica
     * nunca. Idempotente: el bloqueo de la factura serializa dos trabajos y el
     * segundo encuentra la nota ya creada.
     */
    public function anularPorCancelacion(Pedido $pedido): ?DocumentoFiscal
    {
        $nota = DB::transaction(function () use ($pedido) {
            $factura = DocumentoFiscal::where('pedido_id', $pedido->id)->where('principal', 1)->lockForUpdate()->first();

            if ($factura === null || $factura->estado === EstadoDocumentoFiscal::Anulado) {
                return null;
            }

            if ($factura->estado !== EstadoDocumentoFiscal::Certificado) {
                $factura->forceFill(['estado' => EstadoDocumentoFiscal::Anulado, 'error' => null])->save();
                $this->auditoria->registrar(EventoAuditoria::DocumentoFiscalAnulado, $factura, ['pedido' => $pedido->numero, 'numero' => $factura->numero]);

                return null;
            }

            $existente = DocumentoFiscal::where('documento_origen_id', $factura->id)->whereNull('devolucion_id')->first();

            if ($existente !== null) {
                return $existente;
            }

            $ahora = now();

            return $this->crear($pedido, TipoDte::Ncre, $factura->regimen, $this->calcularNota($factura, null, $ahora), $factura->nit_receptor, $factura->nombre_receptor, $ahora, [
                'documento_origen_id' => $factura->id,
            ]);
        });

        if ($nota !== null && ! $nota->certificado()) {
            $this->certificar($nota);
        }

        return $nota?->refresh();
    }

    /** @throws Throwable una falla pasajera, para que la cola reintente */
    public function certificar(DocumentoFiscal $documento): void
    {
        $falla = null;

        DB::transaction(function () use ($documento, &$falla) {
            // El bloqueo evita que dos trabajos certifiquen el mismo documento a la vez.
            $bloqueado = DocumentoFiscal::with(['pedido.items', 'pedido.cliente', 'origen', 'devolucion.items.pedidoItem'])
                ->whereKey($documento->id)->lockForUpdate()->firstOrFail();

            if (in_array($bloqueado->estado, [EstadoDocumentoFiscal::Certificado, EstadoDocumentoFiscal::Anulado], true)) {
                return;
            }

            $bloqueado->intentos++;

            try {
                $datos = $this->datosDelDte($bloqueado);
                $certificacion = $this->certificador->certificar($bloqueado, $this->generador->generar($datos));

                $bloqueado->forceFill([
                    'uuid_autorizacion' => $certificacion['uuid'],
                    'fecha_certificacion' => $certificacion['fecha'],
                    'xml' => $this->generador->generar($datos, $certificacion),
                    'estado' => EstadoDocumentoFiscal::Certificado,
                    'error' => null,
                ])->save();

                $this->auditoria->registrar(EventoAuditoria::DocumentoFiscalEmitido, $bloqueado, [
                    'pedido' => $bloqueado->pedido->numero,
                    'tipo' => $bloqueado->tipo_dte,
                    'numero' => $bloqueado->numero,
                    'autorizacion' => $certificacion['uuid'],
                    'total' => $bloqueado->total,
                ]);

                // El comprador recibe el PDF por correo; sigue descargable desde su pedido si el correo no sale.
                ServicioCorreos::encolar(TipoCorreo::DocumentoFiscal, $bloqueado->tienda_id, $bloqueado->id);
            } catch (ErrorCertificacion $e) {
                // Rechazo definitivo: reintentar no sirve hasta que la tienda corrija el dato.
                $yaAvisado = $bloqueado->getOriginal('estado') === EstadoDocumentoFiscal::Error;
                $bloqueado->forceFill(['estado' => EstadoDocumentoFiscal::Error, 'error' => mb_substr($e->getMessage(), 0, 255)])->save();
                if (! $yaAvisado) {
                    $this->notificaciones->facturaRechazada($bloqueado);
                }
            } catch (Throwable $e) {
                // Falla pasajera: queda registrada con un mensaje genérico y la cola reintenta.
                $bloqueado->forceFill(['estado' => EstadoDocumentoFiscal::Error, 'error' => self::ERROR_PASAJERO])->save();
                $falla = $e;
            }
        });

        if ($falla !== null) {
            throw $falla;
        }
    }

    /** La tienda pide otro intento después de corregir el dato que faltaba. Se emite en la cola. */
    public function reintentar(DocumentoFiscal $documento, User $usuario): void
    {
        if ($documento->estado !== EstadoDocumentoFiscal::Error) {
            throw new ReglaFiscal('Solo se reintenta un documento que quedó con error.');
        }

        $this->auditoria->registrar(EventoAuditoria::DocumentoFiscalReintentado, $documento, ['numero' => $documento->numero]);

        CertificarDocumentoFiscal::dispatch($documento->tienda_id, $documento->id);
    }

    /**
     * Lo que la factura cobró por cada renglón del pedido, descuento incluido.
     * Es la base de lo que se acredita al devolverlo.
     *
     * @return array<int, string> pedido_item_id => total facturado del renglón
     */
    public function totalesFacturadosPorRenglon(Pedido $pedido): array
    {
        $factura = $this->facturaCertificada($pedido);
        $totales = [];

        foreach ($this->calcular($pedido, $factura->regimen, $factura->created_at)['renglones'] as $renglon) {
            if ($renglon['pedido_item_id'] !== null) {
                $totales[$renglon['pedido_item_id']] = $renglon['total'];
            }
        }

        return $totales;
    }

    /** @throws ReglaFiscal */
    public function facturaCertificada(Pedido $pedido): DocumentoFiscal
    {
        $factura = DocumentoFiscal::where('pedido_id', $pedido->id)->where('principal', 1)->first();

        if ($factura === null || ! $factura->certificado()) {
            throw new ReglaFiscal('El pedido aún no tiene su factura certificada. Emítala antes de registrar la devolución.');
        }

        return $factura;
    }

    /** @param  array<string, mixed>  $extra */
    private function crear(Pedido $pedido, TipoDte $tipo, RegimenFiscal $regimen, array $calculo, string $nit, string $nombre, CarbonInterface $fecha, array $extra): DocumentoFiscal
    {
        $documento = new DocumentoFiscal([
            'tipo_dte' => $tipo,
            'regimen' => $regimen,
            'monto_gravable' => $calculo['gravable'],
            'monto_iva' => $calculo['iva'],
            'total' => $calculo['total'],
            'nit_receptor' => $nit,
            'nombre_receptor' => $nombre,
        ]);
        $documento->forceFill($extra + [
            'pedido_id' => $pedido->id,
            'serie' => $tipo->value,
            'numero' => $this->contadores->siguiente('documentos_fiscales:'.$tipo->value),
            'estado' => EstadoDocumentoFiscal::Pendiente,
            'created_at' => $fecha,
        ])->save();

        return $documento;
    }

    /** @return array<string, mixed> */
    private function datosDelDte(DocumentoFiscal $documento): array
    {
        $tienda = $this->contexto->tienda()->loadMissing(['municipio', 'departamento']);
        $faltan = array_keys(array_filter([
            'el NIT' => blank($tienda->nit),
            'la dirección' => blank($tienda->direccion),
            'el municipio' => $tienda->municipio === null || $tienda->departamento === null,
        ]));

        if ($faltan !== []) {
            throw new ErrorCertificacion('Complete '.implode(', ', $faltan).' de la tienda en "Mi tienda" y reintente la emisión.');
        }

        $esNota = $documento->tipo_dte === TipoDte::Ncre;
        $calculo = $esNota
            ? $this->calcularNota($documento->origen, $documento->devolucion, $documento->created_at)
            : $this->calcular($documento->pedido, $documento->regimen, $documento->created_at);

        if ($calculo['total'] !== $documento->total || $calculo['iva'] !== $documento->monto_iva) {
            report(new LogicException("Los montos del documento fiscal {$documento->id} no coinciden con su origen."));

            throw new ErrorCertificacion('Los montos del documento no coinciden con los del pedido. Comuníquese con soporte.');
        }

        $frases = FrasesFel::para($documento->regimen, $this->datosFiscales->escenarioIsr());
        $referencia = null;

        if ($esNota) {
            $origen = $documento->origen;
            $referencia = [
                'autorizacion' => $origen->uuid_autorizacion,
                'serie' => $origen->serieSat(),
                'numero' => $origen->numeroSat(),
                'fecha' => $origen->created_at,
                'motivo' => $documento->devolucion?->motivo ?? self::MOTIVO_CANCELACION,
            ];

            if (FrasesFel::notaFueraDePlazo($origen->created_at, $documento->created_at)) {
                $frases[] = FrasesFel::NOTA_FUERA_DE_PLAZO;
            }
        }

        return [
            'tipo' => $documento->tipo_dte->value,
            'fecha_emision' => $documento->created_at,
            'moneda' => (string) config('fel.moneda'),
            'emisor' => [
                'nit' => $tienda->nit,
                'nombre' => $tienda->nombre,
                'establecimiento' => $tienda->codigo_establecimiento,
                'comercial' => $tienda->nombre,
                'afiliacion' => $documento->regimen->afiliacionIva(),
                'correo' => $tienda->email,
                'direccion' => $tienda->direccion,
                'municipio' => $tienda->municipio->nombre,
                'departamento' => $tienda->departamento->nombre,
            ],
            'receptor' => [
                'id' => $documento->nit_receptor,
                'nombre' => $documento->nombre_receptor,
                'correo' => $documento->pedido->cliente?->email,
            ],
            'frases' => $frases,
            'desglosa_iva' => $documento->regimen->desglosaIva(),
            'calculo' => $calculo,
            'referencia' => $referencia,
        ];
    }

    /** Renglones del pedido (precios congelados) más el envío como servicio. */
    private function calcular(Pedido $pedido, RegimenFiscal $regimen, CarbonInterface $fecha): array
    {
        $renglones = $pedido->items()->orderBy('id')->get()->map(fn ($item) => [
            'pedido_item_id' => $item->id,
            'descripcion' => $this->descripcion($item),
            'cantidad' => $item->cantidad,
            'precio_unitario' => $item->precio_unitario,
            'bien_o_servicio' => 'B',
            'admite_descuento' => true,
        ])->all();

        if (bccomp($pedido->costo_envio, '0', 2) === 1) {
            $renglones[] = $this->renglonEnvio($pedido->costo_envio);
        }

        $calculo = $this->calculadora->calcular($regimen, $renglones, $pedido->descuento, $fecha);

        if ($calculo['total'] !== $pedido->total) {
            throw new LogicException("El desglose del pedido {$pedido->id} no suma su total.");
        }

        return $calculo;
    }

    /**
     * Desglose de una NCRE, con el régimen de la factura que corrige. Por una
     * devolución: los renglones devueltos, cada uno con el descuento que tuvo
     * en la factura, más el envío si se devolvió. Por una cancelación: lo
     * mismo que la factura.
     */
    private function calcularNota(DocumentoFiscal $factura, ?Devolucion $devolucion, CarbonInterface $fecha): array
    {
        if ($devolucion === null) {
            return $this->calcular($factura->pedido, $factura->regimen, $fecha);
        }

        $renglones = $devolucion->items()->with('pedidoItem')->get()->map(function ($renglon) {
            $precio = bcmul($renglon->pedidoItem->precio_unitario, (string) $renglon->cantidad, 2);

            return [
                'pedido_item_id' => $renglon->pedido_item_id,
                'descripcion' => $this->descripcion($renglon->pedidoItem),
                'cantidad' => $renglon->cantidad,
                'precio_unitario' => $renglon->pedidoItem->precio_unitario,
                'bien_o_servicio' => 'B',
                'admite_descuento' => true,
                'descuento' => bcsub($precio, $renglon->monto, 2),
            ];
        })->all();

        if (bccomp($devolucion->monto_envio, '0', 2) === 1) {
            $renglones[] = $this->renglonEnvio($devolucion->monto_envio) + ['descuento' => '0.00'];
        }

        return $this->calculadora->calcular($factura->regimen, $renglones, null, $fecha);
    }

    private function renglonEnvio(string $costo): array
    {
        return [
            'pedido_item_id' => null,
            'descripcion' => 'Envío a domicilio',
            'cantidad' => 1,
            'precio_unitario' => $costo,
            'bien_o_servicio' => 'S',
            'admite_descuento' => false,
        ];
    }

    private function descripcion($item): string
    {
        return $item->descripcion_variante ? $item->nombre_producto.' · '.$item->descripcion_variante : $item->nombre_producto;
    }
}
