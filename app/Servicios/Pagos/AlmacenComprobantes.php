<?php

namespace App\Servicios\Pagos;

use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Comprobantes de transferencia: traen nombres, cuentas y montos del comprador.
 * Van al disco privado "comprobantes", nunca al volumen público de las fotos ni a
 * Cloudinary, y solo los entrega ComprobanteController a quien puede ver el
 * pedido (inspección de seguridad del 03/12/2026, hallazgo 2).
 *
 * Se procesan como las fotos (AlmacenLocal): WebP en tres anchos, sin metadatos
 * y con nombre generado.
 */
class AlmacenComprobantes
{
    public const DISCO = 'comprobantes';

    /** tiendas/{id}/comprobantes/{ulid}, como en el volumen público de antes. */
    private const FORMATO_ID = '#^tiendas/\d+/comprobantes/[0-9a-z]{26}$#';

    private readonly AlmacenLocal $local;

    public function __construct()
    {
        $this->local = new AlmacenLocal(self::DISCO);
    }

    public function guardar(UploadedFile $archivo, int $tiendaId): string
    {
        return $this->local->subir($archivo, 'tiendas/'.$tiendaId.'/comprobantes');
    }

    public function eliminar(string $publicId): void
    {
        $this->local->eliminar($publicId);
    }

    /** Los bytes en WebP del ancho guardado más cercano. Null si no hay archivo. */
    public function archivo(string $publicId, int $ancho): ?string
    {
        return $this->local->archivo($publicId, $ancho);
    }

    /**
     * Los comprobantes que quedaron en el volumen público (antes de este cambio).
     *
     * @return list<string> sus public_id
     */
    public function pendientesDeMover(): array
    {
        $publico = Storage::disk(AlmacenLocal::DISCO);
        $pendientes = [];

        foreach ($publico->directories('tiendas') as $tienda) {
            foreach ($publico->directories($tienda.'/comprobantes') as $publicId) {
                if (preg_match(self::FORMATO_ID, $publicId) === 1) {
                    $pendientes[] = $publicId;
                }
            }
        }

        return $pendientes;
    }

    /**
     * Copia los archivos de un comprobante al disco privado y, ya copiados, los
     * borra del público. Si la copia falla, el público queda intacto.
     */
    public function moverDelVolumenPublico(string $publicId): void
    {
        if (preg_match(self::FORMATO_ID, $publicId) !== 1) {
            return;
        }

        $publico = Storage::disk(AlmacenLocal::DISCO);
        $privado = Storage::disk(self::DISCO);

        foreach ($publico->files($publicId) as $archivo) {
            $privado->put($archivo, $publico->get($archivo));
        }

        $publico->deleteDirectory($publicId);
    }
}
