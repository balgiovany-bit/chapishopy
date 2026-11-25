<?php

namespace App\Servicios\Fiscal;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EventoAuditoria;
use App\Enums\RegimenFiscal;
use App\Jobs\EmitirDocumentoFiscal;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Excepciones\ReglaFiscal;
use App\Servicios\Fiscal\Certificacion\Certificador;
use App\Servicios\Fiscal\Certificacion\ErrorCertificacion;
use App\Servicios\ServicioContadores;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/**
 * Emisión de la factura de un pedido pagado, siempre desde la cola
 * (EmitirDocumentoFiscal), nunca dentro de una petición web.
 *
 * 1. preparar: crea el documento en "pendiente" con su número y sus montos,
 *    en una transacción. El índice único (pedido_id, principal) hace que un
 *    trabajo repetido o simultáneo encuentre el existente en vez de facturar
 *    dos veces; el número se toma en la misma transacción, sin huecos.
 * 2. certificar: arma el XML, lo certifica y lo guarda. Si falla, el
 *    documento queda en "error" con su número; el reintento lo conserva.
 */
class ServicioDocumentosFiscales
{
    private const ERROR_PASAJERO = 'El certificador no respondió. La emisión se reintentará automáticamente.';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioContadores $contadores,
        private readonly CalculadoraFiscal $calculadora,
        private readonly GeneradorXmlDte $generador,
        private readonly Certificador $certificador,
        private readonly ServicioDatosFiscales $datosFiscales,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    /** Prepara y certifica la factura de un pedido pagado. No hace nada si el pedido no se pagó. */
    public function emitirParaPedido(Pedido $pedido): ?DocumentoFiscal
    {
        if (! $pedido->estado->fuePagado()) {
            return null;
        }

        $documento = $this->preparar($pedido);

        if (! $documento->certificado()) {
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
                $tienda = $this->contexto->tienda();
                $tipo = $tienda->regimen_fiscal->tipoDte();
                $ahora = now();
                $calculo = $this->calcular($pedido, $tienda->regimen_fiscal, $ahora);

                $documento = new DocumentoFiscal([
                    'tipo_dte' => $tipo,
                    'regimen' => $tienda->regimen_fiscal,
                    'monto_gravable' => $calculo['gravable'],
                    'monto_iva' => $calculo['iva'],
                    'total' => $calculo['total'],
                    'nit_receptor' => $pedido->nit_facturacion,
                    'nombre_receptor' => $pedido->nombre_facturacion,
                ]);
                $documento->forceFill([
                    'pedido_id' => $pedido->id,
                    'principal' => 1,
                    'serie' => $tipo->value,
                    'numero' => $this->contadores->siguiente('documentos_fiscales:'.$tipo->value),
                    'estado' => EstadoDocumentoFiscal::Pendiente,
                    'created_at' => $ahora,
                ])->save();

                return $documento;
            });
        } catch (UniqueConstraintViolationException) {
            // Otro trabajo lo creó al mismo tiempo: la transacción se revirtió entera, número incluido.
            return $existente() ?? throw new LogicException('Documento fiscal duplicado que no se encuentra.');
        }
    }

    /** @throws Throwable una falla pasajera, para que la cola reintente */
    public function certificar(DocumentoFiscal $documento): void
    {
        $falla = null;

        DB::transaction(function () use ($documento, &$falla) {
            // El bloqueo evita que dos trabajos certifiquen el mismo documento a la vez.
            $bloqueado = DocumentoFiscal::with(['pedido.items', 'pedido.cliente'])->whereKey($documento->id)->lockForUpdate()->firstOrFail();

            if ($bloqueado->certificado()) {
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
            } catch (ErrorCertificacion $e) {
                // Rechazo definitivo: reintentar no sirve hasta que la tienda corrija el dato.
                $bloqueado->forceFill(['estado' => EstadoDocumentoFiscal::Error, 'error' => mb_substr($e->getMessage(), 0, 255)])->save();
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

        EmitirDocumentoFiscal::dispatch($documento->tienda_id, $documento->pedido_id);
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

        $calculo = $this->calcular($documento->pedido, $documento->regimen, $documento->created_at);

        if ($calculo['total'] !== $documento->total || $calculo['iva'] !== $documento->monto_iva) {
            report(new LogicException("Los montos del documento fiscal {$documento->id} no coinciden con su pedido."));

            throw new ErrorCertificacion('Los montos del documento no coinciden con los del pedido. Comuníquese con soporte.');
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
            'frases' => FrasesFel::para($documento->regimen, $this->datosFiscales->escenarioIsr()),
            'desglosa_iva' => $documento->regimen->desglosaIva(),
            'calculo' => $calculo,
        ];
    }

    /** Renglones del pedido (precios congelados) más el envío como servicio. */
    private function calcular(Pedido $pedido, RegimenFiscal $regimen, CarbonInterface $fecha): array
    {
        $renglones = $pedido->items()->orderBy('id')->get()->map(fn ($item) => [
            'descripcion' => $item->descripcion_variante ? $item->nombre_producto.' · '.$item->descripcion_variante : $item->nombre_producto,
            'cantidad' => $item->cantidad,
            'precio_unitario' => $item->precio_unitario,
            'bien_o_servicio' => 'B',
            'admite_descuento' => true,
        ])->all();

        if (bccomp($pedido->costo_envio, '0', 2) === 1) {
            $renglones[] = [
                'descripcion' => 'Envío a domicilio',
                'cantidad' => 1,
                'precio_unitario' => $pedido->costo_envio,
                'bien_o_servicio' => 'S',
                'admite_descuento' => false,
            ];
        }

        $calculo = $this->calculadora->calcular($regimen, $renglones, $pedido->descuento, $fecha);

        if ($calculo['total'] !== $pedido->total) {
            throw new LogicException("El desglose del pedido {$pedido->id} no suma su total.");
        }

        return $calculo;
    }
}
