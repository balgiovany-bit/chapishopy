<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\FiltrarDocumentosRequest;
use App\Models\DocumentoFiscal;
use App\Servicios\Excepciones\ReglaFiscal;
use App\Servicios\Fiscal\RenderizadorFactura;
use App\Servicios\Fiscal\ServicioDocumentosFiscales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Documentos fiscales de la tienda activa: listado, descarga del PDF y del XML, y reintento de emisión. */
class DocumentoFiscalController extends Controller
{
    public function __construct(
        private readonly ServicioDocumentosFiscales $documentos,
        private readonly RenderizadorFactura $renderizador,
    ) {}

    public function index(FiltrarDocumentosRequest $request): View
    {
        $filtros = $request->validated();

        return view('panel.documentos.index', [
            'documentos' => DocumentoFiscal::query()
                ->select(['id', 'tienda_id', 'pedido_id', 'tipo_dte', 'serie', 'numero', 'uuid_autorizacion', 'fecha_certificacion', 'total', 'nit_receptor', 'nombre_receptor', 'estado', 'created_at'])
                ->with('pedido:id,tienda_id,numero')
                ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
                ->when($filtros['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo_dte', $tipo))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'filtros' => $filtros,
        ]);
    }

    public function pdf(DocumentoFiscal $documento): Response
    {
        abort_unless($documento->certificado(), 404);

        return response($this->renderizador->pdf($documento), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->renderizador->nombreArchivo($documento).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function xml(DocumentoFiscal $documento): Response
    {
        abort_unless($documento->certificado(), 404);

        return response($documento->xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.str_replace('.pdf', '.xml', $this->renderizador->nombreArchivo($documento)).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function reintentar(Request $request, DocumentoFiscal $documento): RedirectResponse
    {
        try {
            $this->documentos->reintentar($documento, $request->user());
        } catch (ReglaFiscal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Se pidió de nuevo la emisión del documento.');
    }
}
