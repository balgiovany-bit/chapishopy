<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ExportarClientesRequest;
use App\Http\Requests\Panel\ExportarContabilidadRequest;
use App\Http\Requests\Panel\ExportarPedidosRequest;
use App\Http\Requests\Panel\ExportarProductosRequest;
use App\Servicios\Exportacion\ServicioExportacion;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Exportar a Excel: un CSV en UTF-8 con BOM (Excel lee bien las tildes) y fin de línea de Windows. */
class ExportacionController extends Controller
{
    public function __construct(private readonly ServicioExportacion $exportacion) {}

    public function pedidos(ExportarPedidosRequest $request): StreamedResponse
    {
        return $this->descargar($this->exportacion->pedidos($request->validated()));
    }

    public function clientes(ExportarClientesRequest $request): StreamedResponse
    {
        return $this->descargar($this->exportacion->clientes($request->validated('buscar'), (bool) $request->validated('promociones')));
    }

    public function productos(ExportarProductosRequest $request): StreamedResponse
    {
        return $this->descargar($this->exportacion->productos());
    }

    public function contabilidad(ExportarContabilidadRequest $request): StreamedResponse
    {
        return $this->descargar($this->exportacion->contabilidad($request->periodo()));
    }

    /** @param  array{archivo: string, filas: list<list<string|int>>}  $exportacion */
    private function descargar(array $exportacion): StreamedResponse
    {
        return response()->streamDownload(function () use ($exportacion) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            foreach ($exportacion['filas'] as $fila) {
                fputcsv($salida, $fila, ',', '"', '', "\r\n");
            }
            fclose($salida);
        }, $exportacion['archivo'], ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
