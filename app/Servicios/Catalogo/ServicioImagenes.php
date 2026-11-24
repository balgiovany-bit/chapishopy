<?php

namespace App\Servicios\Catalogo;

use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Fotos de producto en el CDN. La subida ocurre fuera de la transacción (no se
 * retiene un bloqueo durante una llamada de red); el límite se vuelve a revisar
 * con el producto bloqueado antes de guardar, y si ya no alcanza se borra lo
 * subido.
 */
class ServicioImagenes
{
    public function __construct(
        private readonly AlmacenImagenes $almacen,
        private readonly ServicioLimitesPlan $limites,
        private readonly ContextoTienda $contexto,
    ) {}

    /**
     * @param  list<UploadedFile>  $archivos
     *
     * @throws LimitePlanExcedido
     */
    public function subir(Producto $producto, array $archivos, ?string $textoAlternativo = null): void
    {
        $tienda = $this->contexto->tienda()->loadMissing('suscripcionVigente.plan');
        $this->limites->verificarImagenesAdicionales($tienda, $producto, count($archivos));

        $carpeta = 'tiendas/'.$tienda->id.'/productos';
        $subidas = [];

        try {
            foreach ($archivos as $archivo) {
                $subidas[] = $this->almacen->subir($archivo, $carpeta);
            }

            DB::transaction(function () use ($producto, $tienda, $subidas, $textoAlternativo) {
                $bloqueado = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();
                $this->limites->verificarImagenesAdicionales($tienda, $bloqueado, count($subidas));
                $orden = (int) $bloqueado->imagenes()->max('orden');

                foreach ($subidas as $indice => $publicId) {
                    $imagen = new ImagenProducto([
                        'public_id' => $publicId,
                        'orden' => $orden + $indice + 1,
                        'texto_alternativo' => $textoAlternativo ?: $bloqueado->nombre,
                    ]);
                    $imagen->producto()->associate($bloqueado);
                    $imagen->save();
                }
            });
        } catch (Throwable $error) {
            foreach ($subidas as $publicId) {
                $this->almacen->eliminar($publicId);
            }

            throw $error;
        }
    }

    public function eliminar(ImagenProducto $imagen): void
    {
        $publicId = $imagen->public_id;
        $imagen->delete();

        DB::afterCommit(fn () => $this->almacen->eliminar($publicId));
    }
}
