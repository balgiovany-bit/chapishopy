<?php

namespace App\Servicios\Contenido;

use App\Enums\EventoAuditoria;
use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Apariencia de la vitrina de la tienda activa. Colores ya validados como
 * hexadecimales, plantilla del enum, logo y banner al almacén de imágenes
 * (nunca al disco de la aplicación).
 */
class ServicioApariencia
{
    public function __construct(
        private readonly AlmacenImagenes $almacen,
        private readonly ContextoTienda $contexto,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    public function actual(): TiendaApariencia
    {
        // Toda tienda nace con su apariencia; esto cubre las creadas antes de esa regla.
        return TiendaApariencia::firstOrCreate([]);
    }

    /**
     * @param  array{color_primario: string, color_secundario: string, plantilla: string, mostrar_marca_plataforma?: bool}  $datos
     */
    public function actualizar(array $datos, ?UploadedFile $logo = null, ?UploadedFile $banner = null, bool $quitarLogo = false, bool $quitarBanner = false): void
    {
        $carpeta = 'tiendas/'.$this->contexto->id().'/apariencia';
        $subidas = [];

        try {
            // Las subidas van fuera de la transacción: no se retiene un bloqueo durante una llamada de red.
            if ($logo !== null) {
                $subidas['logo_public_id'] = $this->almacen->subir($logo, $carpeta);
            }
            if ($banner !== null) {
                $subidas['banner_public_id'] = $this->almacen->subir($banner, $carpeta);
            }

            DB::transaction(function () use ($datos, $subidas, $quitarLogo, $quitarBanner) {
                $apariencia = TiendaApariencia::lockForUpdate()->firstOrCreate([]);
                $anteriores = [];

                foreach (['logo_public_id' => $quitarLogo, 'banner_public_id' => $quitarBanner] as $columna => $quitar) {
                    if (isset($subidas[$columna]) || $quitar) {
                        $anteriores[] = $apariencia->{$columna};
                        $apariencia->{$columna} = $subidas[$columna] ?? null;
                    }
                }

                $apariencia->fill([
                    'color_primario' => strtoupper($datos['color_primario']),
                    'color_secundario' => strtoupper($datos['color_secundario']),
                    'plantilla' => PlantillaVitrina::from($datos['plantilla']),
                    'mostrar_marca_plataforma' => (bool) ($datos['mostrar_marca_plataforma'] ?? false),
                ]);

                $cambios = array_keys($apariencia->getDirty());
                $apariencia->save();

                if ($cambios !== []) {
                    $this->auditoria->registrar(EventoAuditoria::TiendaActualizada, $apariencia, ['seccion' => 'apariencia', 'campos' => $cambios]);
                }

                foreach (array_filter($anteriores) as $publicId) {
                    DB::afterCommit(fn () => $this->almacen->eliminar($publicId));
                }
            });
        } catch (Throwable $error) {
            foreach ($subidas as $publicId) {
                $this->almacen->eliminar($publicId);
            }

            throw $error;
        }
    }
}
