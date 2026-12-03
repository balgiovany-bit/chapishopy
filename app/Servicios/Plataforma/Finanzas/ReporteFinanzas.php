<?php

namespace App\Servicios\Plataforma\Finanzas;

use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Reporte mensual para la dirección, en PDF, con la misma herramienta y las
 * mismas restricciones que las facturas: sin recursos remotos, sin PHP ni
 * JavaScript embebidos. No se guarda archivo: se genera al descargarlo.
 */
class ReporteFinanzas
{
    public function __construct(private readonly ServicioFinanzas $finanzas) {}

    public function pdf(CarbonImmutable $mes): string
    {
        $opciones = new Options;
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $opciones->setIsJavascriptEnabled(false);
        $opciones->setDefaultFont('DejaVu Sans');
        $opciones->setFontCache($this->carpetaFuentes());
        $opciones->setTempDir(sys_get_temp_dir());
        $opciones->setChroot([resource_path('views')]);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($this->html($mes), 'UTF-8');
        $dompdf->setPaper('letter');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function html(CarbonImmutable $mes): string
    {
        $resumen = $this->finanzas->resumenMes($mes);

        return view('plataforma.finanzas.reporte-pdf', [
            'resumen' => $resumen,
            'serie' => $this->finanzas->serie(6),
            'proyeccion' => $this->finanzas->proyeccion(),
            'comisiones' => $this->finanzas->comisionesDelMes($mes),
            'cobros' => $this->finanzas->cobrosDelMes($mes),
            'gastos' => $this->finanzas->gastosDelMes($mes),
            'generado' => now(),
        ])->render();
    }

    public function nombreArchivo(CarbonImmutable $mes): string
    {
        return 'finanzas-chapishopy-'.$mes->format('Y-m').'.pdf';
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
