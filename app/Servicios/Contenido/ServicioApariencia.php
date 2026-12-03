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
use App\Servicios\Vitrina\TemaVitrina;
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
        private readonly QuitadorFondoLogo $quitadorFondo,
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

            $this->guardar($datos, $subidas, $quitarLogo, $quitarBanner, $personalizacion);
        } catch (Throwable $error) {
            foreach ($subidas as $publicId) {
                $this->almacen->eliminar($publicId);
            }

            throw $error;
        }
    }

    /**
     * Lo que manda la pestaña de estilo del editor de la tienda. El logo ya se
     * subió al elegirlo (subirLogo) y aquí llega su public_id validado; con
     * $cambiarLogo y sin logo, se quita. Va dentro de la transacción del
     * guardado único del editor.
     *
     * @param  array{color_primario: string, color_secundario: string, plantilla: string, mostrar_marca_plataforma?: bool}  $datos
     */
    public function aplicarDesdeEditor(array $datos, bool $cambiarLogo, ?string $logo, array $personalizacion): void
    {
        $this->guardar($datos, $cambiarLogo && $logo !== null ? ['logo_public_id' => $logo] : [], $cambiarLogo && $logo === null, false, $personalizacion);
    }

    /** Un logo solo puede ser una imagen de la apariencia de esta tienda, con el formato del almacén. */
    public function patronLogo(): string
    {
        return '#^tiendas/'.(int) $this->contexto->id().'/apariencia/[0-9a-z]{26}\z#';
    }

    /** Sube un logo nuevo sin aplicarlo: la tienda lo usa al guardar el editor. */
    public function subirLogo(UploadedFile $archivo): string
    {
        return $this->almacen->subir($archivo, 'tiendas/'.$this->contexto->id().'/apariencia');
    }

    /**
     * Crea una copia del logo sin su fondo liso, sin aplicarla: la tienda la usa
     * al guardar el editor, y el original sigue ahí para deshacer. Null si el
     * fondo no es de un solo color o la imagen no tiene archivo.
     */
    public function quitarFondoLogo(string $publicId): ?string
    {
        $contenido = $this->almacen->contenido($publicId);
        $png = $contenido === null ? null : $this->quitadorFondo->procesar($contenido);
        if ($png === null) {
            return null;
        }

        $ruta = tempnam(sys_get_temp_dir(), 'logo');
        try {
            file_put_contents($ruta, $png);

            return $this->subirLogo(new UploadedFile($ruta, 'logo.png', 'image/png', null, true));
        } finally {
            @unlink($ruta);
        }
    }

    /**
     * La apariencia y la personalización del borrador del editor, sin
     * guardarlas, para la vista previa. Lo que no pasa las listas blancas se
     * queda como está guardado: un color a medio escribir no rompe la vista.
     *
     * @return array{0: TiendaApariencia, 1: PersonalizacionVitrina}
     */
    public function borrador(array $entrada): array
    {
        $guardada = $this->actual();
        $borrador = $guardada->replicate();

        foreach (['color_primario', 'color_secundario'] as $color) {
            if (is_string($entrada[$color] ?? null) && preg_match(TemaVitrina::PATRON_COLOR, $entrada[$color]) === 1) {
                $borrador->{$color} = strtoupper($entrada[$color]);
            }
        }
        if (is_string($entrada['plantilla'] ?? null) && ($plantilla = PlantillaVitrina::tryFrom($entrada['plantilla'])) !== null) {
            $borrador->plantilla = $plantilla;
        }
        if (array_key_exists('mostrar_marca_plataforma', $entrada)) {
            $borrador->mostrar_marca_plataforma = filter_var($entrada['mostrar_marca_plataforma'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('logo', $entrada)) {
            $logo = $entrada['logo'];
            if ($logo === null || $logo === '') {
                $borrador->logo_public_id = null;
            } elseif (is_string($logo) && preg_match($this->patronLogo(), $logo) === 1 && $logo !== $guardada->banner_public_id) {
                $borrador->logo_public_id = $logo;
            }
        }

        $vitrina = is_array($entrada['vitrina'] ?? null) ? $entrada['vitrina'] : [];
        foreach (['mostrar_descripcion', 'whatsapp_flotante', 'mostrar_ubicaciones'] as $bandera) {
            if (array_key_exists($bandera, $vitrina)) {
                $vitrina[$bandera] = filter_var($vitrina[$bandera], FILTER_VALIDATE_BOOLEAN);
            }
        }
        $actual = $this->personalizacion()->aArreglo();
        if (is_array($vitrina['redes'] ?? null)) {
            $vitrina['redes'] = array_replace($actual['redes'], $vitrina['redes']);
        }

        // Las secciones y ventajas de antes no se editan aquí: siguen como están.
        unset($vitrina['secciones'], $vitrina['ventajas']);

        return [$borrador, PersonalizacionVitrina::desdeArreglo(array_replace($actual, $vitrina))];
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
     * Escribe la apariencia y la personalización con la fila bloqueada. Las
     * imágenes nuevas ya están en el almacén; las reemplazadas se borran solo
     * si la transacción se confirma.
     *
     * @param  array<string, string>  $subidas  columna => public_id nuevo
     */
    private function guardar(array $datos, array $subidas, bool $quitarLogo, bool $quitarBanner, ?array $personalizacion): void
    {
        DB::transaction(function () use ($datos, $subidas, $quitarLogo, $quitarBanner, $personalizacion) {
            $apariencia = TiendaApariencia::lockForUpdate()->firstOrCreate([]);
            $anteriores = [];

            foreach (['logo_public_id' => $quitarLogo, 'banner_public_id' => $quitarBanner] as $columna => $quitar) {
                if (isset($subidas[$columna]) || $quitar) {
                    $nuevo = $subidas[$columna] ?? null;
                    // Solo se borra lo que de verdad se reemplaza: volver a mandar el mismo logo no lo pierde.
                    if ($apariencia->{$columna} !== $nuevo) {
                        $anteriores[] = $apariencia->{$columna};
                    }
                    $apariencia->{$columna} = $nuevo;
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
