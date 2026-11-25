<?php

namespace App\Servicios\Fiscal;

use App\Models\DocumentoFiscal;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;

/**
 * Arma el XML del DTE con la estructura del esquema GT_Documento de la SAT
 * (espacio de nombres fel/0.2.0). Se construye con DOMDocument, nunca
 * concatenando texto, así que ningún dato del comercio o del comprador puede
 * romper ni inyectar estructura.
 *
 * Primero se genera sin el bloque de certificación (lo que se envía al
 * certificador) y luego con él (lo que se guarda).
 */
class GeneradorXmlDte
{
    public const ESPACIO = 'http://www.sat.gob.gt/dte/fel/0.2.0';

    public const ESPACIO_REFERENCIA = 'http://www.sat.gob.gt/face2/ComplementoReferenciaNota/0.1.0';

    private const FIRMA = 'http://www.w3.org/2000/09/xmldsig#';

    private DOMDocument $dom;

    /**
     * @param  array{tipo: string, fecha_emision: CarbonInterface, moneda: string,
     *     emisor: array{nit: string, nombre: string, establecimiento: int, comercial: string, afiliacion: string, correo: ?string, direccion: string, municipio: string, departamento: string},
     *     receptor: array{id: string, nombre: string, correo: ?string},
     *     frases: list<array{tipo: int, escenario: int}>, desglosa_iva: bool,
     *     calculo: array{renglones: list<array<string, mixed>>, total: string, iva: string}}  $datos
     * @param  array{uuid: string, fecha: CarbonInterface, nit_certificador: string, nombre_certificador: string}|null  $certificacion
     */
    public function generar(array $datos, ?array $certificacion = null): string
    {
        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;

        $raiz = $this->dom->createElementNS(self::ESPACIO, 'dte:GTDocumento');
        $raiz->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:ds', self::FIRMA);
        $raiz->setAttribute('Version', '0.1');
        $this->dom->appendChild($raiz);

        $sat = $this->elemento($raiz, 'SAT', atributos: ['ClaseDocumento' => 'dte']);
        $dte = $this->elemento($sat, 'DTE', atributos: ['ID' => 'DatosCertificados']);
        $emision = $this->elemento($dte, 'DatosEmision', atributos: ['ID' => 'DatosEmision']);

        $this->elemento($emision, 'DatosGenerales', atributos: [
            'Tipo' => $datos['tipo'],
            'FechaHoraEmision' => $this->fecha($datos['fecha_emision']),
            'CodigoMoneda' => $datos['moneda'],
        ]);

        $this->emisor($emision, $datos['emisor']);
        $this->receptor($emision, $datos['receptor']);

        $frases = $this->elemento($emision, 'Frases');
        foreach ($datos['frases'] as $frase) {
            $this->elemento($frases, 'Frase', atributos: ['TipoFrase' => (string) $frase['tipo'], 'CodigoEscenario' => (string) $frase['escenario']]);
        }

        $this->items($emision, $datos['calculo']['renglones'], $datos['desglosa_iva']);

        $totales = $this->elemento($emision, 'Totales');
        if ($datos['desglosa_iva']) {
            $impuestos = $this->elemento($totales, 'TotalImpuestos');
            $this->elemento($impuestos, 'TotalImpuesto', atributos: ['NombreCorto' => 'IVA', 'TotalMontoImpuesto' => $datos['calculo']['iva']]);
        }
        $this->elemento($totales, 'GranTotal', $datos['calculo']['total']);

        if (($datos['referencia'] ?? null) !== null) {
            $this->referenciaNota($emision, $datos['referencia']);
        }

        if ($certificacion !== null) {
            $this->certificacion($dte, $certificacion);
        }

        return (string) $this->dom->saveXML();
    }

    private function emisor(DOMElement $padre, array $emisor): void
    {
        $nodo = $this->elemento($padre, 'Emisor', atributos: array_filter([
            'NITEmisor' => $emisor['nit'],
            'NombreEmisor' => $emisor['nombre'],
            'CodigoEstablecimiento' => (string) $emisor['establecimiento'],
            'NombreComercial' => $emisor['comercial'],
            'AfiliacionIVA' => $emisor['afiliacion'],
            'CorreoEmisor' => $emisor['correo'],
        ], fn ($valor) => $valor !== null && $valor !== ''));

        $direccion = $this->elemento($nodo, 'DireccionEmisor');
        $this->elemento($direccion, 'Direccion', $emisor['direccion']);
        $this->elemento($direccion, 'CodigoPostal', '0');
        $this->elemento($direccion, 'Municipio', $emisor['municipio']);
        $this->elemento($direccion, 'Departamento', $emisor['departamento']);
        $this->elemento($direccion, 'Pais', 'GT');
    }

    private function receptor(DOMElement $padre, array $receptor): void
    {
        $this->elemento($padre, 'Receptor', atributos: array_filter([
            'IDReceptor' => $receptor['id'],
            'NombreReceptor' => $receptor['nombre'],
            'CorreoReceptor' => $receptor['correo'],
        ], fn ($valor) => $valor !== null && $valor !== ''));
    }

    private function items(DOMElement $padre, array $renglones, bool $desglosaIva): void
    {
        $items = $this->elemento($padre, 'Items');

        foreach ($renglones as $i => $renglon) {
            $item = $this->elemento($items, 'Item', atributos: ['NumeroLinea' => (string) ($i + 1), 'BienOServicio' => $renglon['bien_o_servicio']]);
            $this->elemento($item, 'Cantidad', (string) $renglon['cantidad']);
            $this->elemento($item, 'UnidadMedida', 'UNI');
            $this->elemento($item, 'Descripcion', $renglon['descripcion']);
            $this->elemento($item, 'PrecioUnitario', $renglon['precio_unitario']);
            $this->elemento($item, 'Precio', $renglon['precio']);
            $this->elemento($item, 'Descuento', $renglon['descuento']);

            if ($desglosaIva) {
                $impuesto = $this->elemento($this->elemento($item, 'Impuestos'), 'Impuesto');
                $this->elemento($impuesto, 'NombreCorto', 'IVA');
                $this->elemento($impuesto, 'CodigoUnidadGravable', '1');
                $this->elemento($impuesto, 'MontoGravable', $renglon['gravable']);
                $this->elemento($impuesto, 'MontoImpuesto', $renglon['iva']);
            }

            $this->elemento($item, 'Total', $renglon['total']);
        }
    }

    /** Complemento de la NCRE que la ata a la factura que corrige. */
    private function referenciaNota(DOMElement $emision, array $referencia): void
    {
        $complemento = $this->elemento($this->elemento($emision, 'Complementos'), 'Complemento', atributos: [
            'IDComplemento' => 'ReferenciasNota',
            'NombreComplemento' => 'ReferenciasNota',
            'URIComplemento' => self::ESPACIO_REFERENCIA,
        ]);

        $nodo = $this->dom->createElementNS(self::ESPACIO_REFERENCIA, 'cno:ReferenciasNota');
        foreach ([
            'Version' => '0.0',
            'NumeroAutorizacionDocumentoOrigen' => $referencia['autorizacion'],
            'SerieDocumentoOrigen' => $referencia['serie'],
            'NumeroDocumentoOrigen' => $referencia['numero'],
            'FechaEmisionDocumentoOrigen' => $referencia['fecha']->copy()->setTimezone('America/Guatemala')->format('Y-m-d'),
            'MotivoAjuste' => $referencia['motivo'],
        ] as $atributo => $valor) {
            $nodo->setAttribute($atributo, $valor);
        }
        $complemento->appendChild($nodo);
    }

    private function certificacion(DOMElement $dte, array $certificacion): void
    {
        $nodo = $this->elemento($dte, 'Certificacion');
        $this->elemento($nodo, 'NITCertificador', $certificacion['nit_certificador']);
        $this->elemento($nodo, 'NombreCertificador', $certificacion['nombre_certificador']);
        $this->elemento($nodo, 'NumeroAutorizacion', $certificacion['uuid'], [
            'Numero' => DocumentoFiscal::numeroDeAutorizacion($certificacion['uuid']),
            'Serie' => DocumentoFiscal::serieDeAutorizacion($certificacion['uuid']),
        ]);
        $this->elemento($nodo, 'FechaHoraCertificacion', $this->fecha($certificacion['fecha']));
    }

    /** @param  array<string, string>  $atributos */
    private function elemento(DOMElement $padre, string $nombre, ?string $texto = null, array $atributos = []): DOMElement
    {
        $nodo = $this->dom->createElementNS(self::ESPACIO, 'dte:'.$nombre);

        foreach ($atributos as $atributo => $valor) {
            $nodo->setAttribute($atributo, $valor);
        }
        if ($texto !== null) {
            // createTextNode escapa: el texto nunca se interpreta como marcado.
            $nodo->appendChild($this->dom->createTextNode($texto));
        }

        $padre->appendChild($nodo);

        return $nodo;
    }

    /** Hora de Guatemala con milisegundos y desfase, como pide el esquema: 2026-11-25T10:30:00.000-06:00. */
    private function fecha(CarbonInterface $fecha): string
    {
        return $fecha->copy()->setTimezone('America/Guatemala')->format('Y-m-d\TH:i:s.vP');
    }
}
