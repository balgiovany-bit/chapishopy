<?php

namespace App\Servicios\Contenido;

use App\Enums\EventoAuditoria;
use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Vitrina\PersonalizacionVitrina;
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

    /** Personalización ampliada de la tienda activa; sin guardar, los valores por defecto. */
    public function personalizacion(): PersonalizacionVitrina
    {
        return PersonalizacionVitrina::desdeJson(
            TiendaConfiguracion::where('clave', PersonalizacionVitrina::CLAVE)->value('valor')
        );
    }

    /**
     * @param  array{color_primario: string, color_secundario: string, plantilla: string, mostrar_marca_plataforma?: bool}  $datos
     * @param  array<string, mixed>|null  $personalizacion  bloque ya validado; null deja la guardada como está
     */
    public function actualizar(array $datos, ?UploadedFile $logo = null, ?UploadedFile $banner = null, bool $quitarLogo = false, bool $quitarBanner = false, ?array $personalizacion = null): void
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

            DB::transaction(function () use ($datos, $subidas, $quitarLogo, $quitarBanner, $personalizacion) {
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

                // El bloqueo de la fila de apariencia también serializa esta escritura.
                if ($personalizacion !== null && $this->guardarPersonalizacion($personalizacion)) {
                    $cambios[] = 'personalizacion';
                }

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

    /**
     * Muestra u oculta la página «Nuestras ubicaciones» sin tocar el resto de
     * la apariencia (se cambia desde «Mi tienda»). Mismo bloqueo y misma
     * auditoría que actualizar().
     */
    public function mostrarUbicaciones(bool $mostrar): void
    {
        DB::transaction(function () use ($mostrar) {
            $apariencia = TiendaApariencia::lockForUpdate()->firstOrCreate([]);

            if ($this->guardarPersonalizacion(['mostrar_ubicaciones' => $mostrar])) {
                // Guardar la apariencia invalida la caché de la vitrina, como al editarla.
                $apariencia->touch();
                $this->auditoria->registrar(EventoAuditoria::TiendaActualizada, $apariencia, ['seccion' => 'apariencia', 'campos' => ['personalizacion']]);
            }
        });
    }

    /**
     * Combina lo recibido con lo guardado y vuelve a pasar todo por
     * PersonalizacionVitrina: lo que se escribe en la base ya está normalizado.
     * Devuelve si hubo cambio.
     */
    private function guardarPersonalizacion(array $recibida): bool
    {
        $registro = TiendaConfiguracion::firstOrNew(['clave' => PersonalizacionVitrina::CLAVE]);
        $actual = PersonalizacionVitrina::desdeJson($registro->valor)->aArreglo();

        if (array_key_exists('redes', $recibida)) {
            $recibida['redes'] = array_replace($actual['redes'], $recibida['redes']);
        }

        $nueva = PersonalizacionVitrina::desdeArreglo(array_replace($actual, $recibida));
        $json = json_encode($nueva->aArreglo(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if ($registro->exists && $registro->valor === $json) {
            return false;
        }

        $registro->valor = $json;
        $registro->save();

        return true;
    }
}
