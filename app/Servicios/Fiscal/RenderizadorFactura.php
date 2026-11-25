<?php

namespace App\Servicios\Fiscal;

use App\Models\DocumentoFiscal;
use App\Servicios\Excepciones\ReglaFiscal;
use App\Servicios\Fiscal\Certificacion\Certificador;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use DOMDocument;
use Dompdf\Dompdf;
use Dompdf\Options;
use DOMXPath;

/**
 * La representación imprimible del documento certificado. Todo lo que muestra
 * sale del XML guardado (el documento legal), no de recalcular el pedido, así
 * que el PDF dice exactamente lo mismo que el DTE. No se guarda archivo: se
 * genera igual cada vez que se descarga.
 */
class RenderizadorFactura
{
    public function __construct(private readonly Certificador $certificador) {}

    public function pdf(DocumentoFiscal $documento): string
    {
        $opciones = new Options;
        // Sin recursos remotos, sin PHP ni JavaScript embebidos: el HTML es nuestro, pero no se le da más poder del necesario.
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $opciones->setIsJavascriptEnabled(false);
        $opciones->setDefaultFont('DejaVu Sans');
        $opciones->setFontCache($this->carpetaFuentes());
        $opciones->setTempDir(sys_get_temp_dir());
        $opciones->setChroot([resource_path('views')]);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($this->html($documento), 'UTF-8');
        $dompdf->setPaper('letter');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function html(DocumentoFiscal $documento): string
    {
        if (! $documento->certificado() || $documento->xml === null) {
            throw new ReglaFiscal('El documento aún no está certificado.');
        }

        return view('fiscal.factura', $this->datos($documento) + ['documento' => $documento])->render();
    }

    public function nombreArchivo(DocumentoFiscal $documento): string
    {
        return sprintf('%s-%s-%s.pdf', $documento->tipo_dte->value, $documento->serieSat(), $documento->numeroSat());
    }

    /** @return array<string, mixed> */
    private function datos(DocumentoFiscal $documento): array
    {
        $dom = new DOMDocument;
        $dom->loadXML($documento->xml, LIBXML_NONET);
        $x = new DOMXPath($dom);
        $x->registerNamespace('dte', GeneradorXmlDte::ESPACIO);
        $texto = fn (string $ruta, $contexto = null) => trim((string) $x->evaluate('string('.$ruta.')', $contexto));

        $items = [];
        foreach ($x->query('//dte:Items/dte:Item') as $item) {
            $items[] = [
                'cantidad' => $texto('dte:Cantidad', $item),
                'descripcion' => $texto('dte:Descripcion', $item),
                'precio_unitario' => $texto('dte:PrecioUnitario', $item),
                'descuento' => $texto('dte:Descuento', $item),
                'iva' => $texto('dte:Impuestos/dte:Impuesto/dte:MontoImpuesto', $item),
                'total' => $texto('dte:Total', $item),
            ];
        }

        $frases = [];
        foreach ($x->query('//dte:Frases/dte:Frase') as $frase) {
            $frases[] = FrasesFel::texto((int) $frase->getAttribute('TipoFrase'), (int) $frase->getAttribute('CodigoEscenario'));
        }

        $emisor = [
            'nit' => $texto('//dte:Emisor/@NITEmisor'),
            'nombre' => $texto('//dte:Emisor/@NombreEmisor'),
            'comercial' => $texto('//dte:Emisor/@NombreComercial'),
            'establecimiento' => $texto('//dte:Emisor/@CodigoEstablecimiento'),
            'direccion' => $texto('//dte:DireccionEmisor/dte:Direccion'),
            'municipio' => $texto('//dte:DireccionEmisor/dte:Municipio'),
            'departamento' => $texto('//dte:DireccionEmisor/dte:Departamento'),
        ];
        $receptor = ['id' => $texto('//dte:Receptor/@IDReceptor'), 'nombre' => $texto('//dte:Receptor/@NombreReceptor')];
        $total = $texto('//dte:Totales/dte:GranTotal');
        $nodoReferencia = $x->query('//*[local-name()="ReferenciasNota"]')->item(0);
        $referencia = $nodoReferencia === null ? null : [
            'autorizacion' => $nodoReferencia->getAttribute('NumeroAutorizacionDocumentoOrigen'),
            'serie' => $nodoReferencia->getAttribute('SerieDocumentoOrigen'),
            'numero' => $nodoReferencia->getAttribute('NumeroDocumentoOrigen'),
            'fecha' => $nodoReferencia->getAttribute('FechaEmisionDocumentoOrigen'),
            'motivo' => $nodoReferencia->getAttribute('MotivoAjuste'),
        ];

        return [
            'emisor' => $emisor,
            'receptor' => $receptor,
            'items' => $items,
            'frases' => array_values(array_filter($frases)),
            'desglosaIva' => $x->query('//dte:Totales/dte:TotalImpuestos')->length > 0,
            'totalIva' => $texto('//dte:TotalImpuesto[@NombreCorto="IVA"]/@TotalMontoImpuesto'),
            'total' => $total,
            'referencia' => $referencia,
            'fechaEmision' => $texto('//dte:DatosGenerales/@FechaHoraEmision'),
            'certificador' => [
                'nit' => $texto('//dte:Certificacion/dte:NITCertificador'),
                'nombre' => $texto('//dte:Certificacion/dte:NombreCertificador'),
                'fecha' => $texto('//dte:Certificacion/dte:FechaHoraCertificacion'),
            ],
            'simulado' => $this->certificador->esSimulado(),
            'qr' => $this->qr($this->certificador->urlVerificacion($documento)
                ?? "DTE {$documento->tipo_dte->value} {$documento->uuid_autorizacion} emisor {$emisor['nit']} receptor {$receptor['id']} total {$total}"),
        ];
    }

    private function qr(string $contenido): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(180, 1), new SvgImageBackEnd)))->writeString($contenido);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function carpetaFuentes(): string
    {
        $carpeta = storage_path('framework/cache/dompdf');

        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        return $carpeta;
    }
}
