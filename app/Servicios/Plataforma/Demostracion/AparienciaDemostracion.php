<?php

namespace App\Servicios\Plataforma\Demostracion;

use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pedido del usuario (03/12/2026): que las tiendas de ejemplo en internet se
 * vean como las dejó en local. guardar() copia al repositorio, por tienda, lo
 * que la hace verse así: logo, banner, colores, plantilla, estilo, secciones
 * de la portada con sus fotos y el punto del mapa. aplicar() lo pone en otra
 * base con los servicios de siempre (cada imagen se vuelve a subir y las
 * anteriores se borran).
 *
 * Las secciones apuntan a categorías, productos y páginas por su número, que
 * cambia de una base a otra: en el archivo van por nombre. Lo que no exista
 * en la tienda de destino se queda sin elegir.
 */
class AparienciaDemostracion
{
    public const ARCHIVO = 'apariencia.json';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioApariencia $apariencia,
        private readonly ServicioEditorTienda $editor,
        private readonly ServicioTiendas $tiendas,
    ) {}

    public static function carpeta(string $slug): string
    {
        return rtrim(config('demostracion.apariencia') ?? database_path('demo/apariencia'), '/\\').'/'.$slug;
    }

    public static function existe(string $slug): bool
    {
        return is_file(self::carpeta($slug).'/'.self::ARCHIVO);
    }

    /** Escribe la carpeta de la tienda (la anterior se reemplaza). Devuelve cuántas imágenes copió. */
    public function guardar(Tienda $tienda): int
    {
        return $this->contexto->ejecutarEn($tienda, function () use ($tienda) {
            $carpeta = self::carpeta($tienda->slug);
            File::deleteDirectory($carpeta);
            File::ensureDirectoryExists($carpeta);

            $apariencia = $this->apariencia->actual();
            $imagenes = 0;
            $copiar = function (?string $publicId, string $nombre) use ($carpeta, &$imagenes): ?string {
                $ruta = $publicId === null ? null : "{$publicId}/1600.webp";
                if ($ruta === null || ! Storage::disk(AlmacenLocal::DISCO)->exists($ruta)) {
                    return null;
                }
                File::put("{$carpeta}/{$nombre}", Storage::disk(AlmacenLocal::DISCO)->get($ruta));
                $imagenes++;

                return $nombre;
            };

            $pagina = PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), (int) $tienda->id);
            $numero = 0;
            $bloques = $pagina === null ? null : $this->recorrer($pagina->aArreglo()['bloques'], function (string $tipo, mixed $valor) use ($copiar, &$numero) {
                return match ($tipo) {
                    'imagen' => is_string($valor) ? $copiar($valor, 'bloque-'.(++$numero).'.webp') : null,
                    'enlace' => $this->enlaceANombre($valor),
                    'categoria' => $valor === null ? null : Categoria::whereKey($valor)->value('nombre'),
                    'productos' => Producto::whereKey((array) $valor)->orderBy('nombre')->pluck('nombre')->all(),
                    default => $valor,
                };
            });

            $datos = [
                'version' => 1,
                'color_primario' => $apariencia->color_primario,
                'color_secundario' => $apariencia->color_secundario,
                'plantilla' => $apariencia->plantilla->value,
                'mostrar_marca_plataforma' => (bool) $apariencia->mostrar_marca_plataforma,
                'logo' => $copiar($apariencia->logo_public_id, 'logo.webp'),
                'banner' => $copiar($apariencia->banner_public_id, 'banner.webp'),
                'personalizacion' => $this->apariencia->personalizacion()->aArreglo(),
                'bloques' => $bloques,
                'ubicacion' => ['latitud' => $tienda->latitud, 'longitud' => $tienda->longitud],
            ];
            File::put("{$carpeta}/".self::ARCHIVO, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");

            return $imagenes;
        });
    }

    /** Pone en la tienda lo guardado en la carpeta $desde (por defecto, la de su enlace). False si no hay carpeta. */
    public function aplicar(Tienda $tienda, ?string $desde = null): bool
    {
        $carpeta = self::carpeta($desde ?? $tienda->slug);
        if (! is_file("{$carpeta}/".self::ARCHIVO)) {
            return false;
        }
        $datos = json_decode((string) file_get_contents("{$carpeta}/".self::ARCHIVO), true, 64, JSON_THROW_ON_ERROR);

        $this->contexto->ejecutarEn($tienda, function () use ($tienda, $datos, $carpeta) {
            $logo = $this->archivo($carpeta, $datos['logo'] ?? null);
            $banner = $this->archivo($carpeta, $datos['banner'] ?? null);

            $this->apariencia->actualizar(
                [
                    'color_primario' => $datos['color_primario'],
                    'color_secundario' => $datos['color_secundario'],
                    'plantilla' => $datos['plantilla'],
                    'mostrar_marca_plataforma' => (bool) ($datos['mostrar_marca_plataforma'] ?? true),
                ],
                $logo,
                $banner,
                quitarLogo: $logo === null,
                quitarBanner: $banner === null,
                personalizacion: is_array($datos['personalizacion'] ?? null) ? $datos['personalizacion'] : null,
            );

            if (is_array($datos['bloques'] ?? null)) {
                $this->editor->guardar($this->recorrer($datos['bloques'], fn (string $tipo, mixed $valor) => match ($tipo) {
                    'imagen' => ($archivo = $this->archivo($carpeta, $valor)) === null ? null : $this->editor->subirImagen($archivo),
                    'enlace' => $this->nombreAEnlace($valor),
                    'categoria' => is_string($valor) ? Categoria::where('nombre', $valor)->value('id') : null,
                    'productos' => Producto::whereIn('nombre', (array) $valor)->orderBy('id')->pluck('id')->all(),
                    default => $valor,
                }));
            }

            $ubicacion = $datos['ubicacion'] ?? [];
            if (isset($ubicacion['latitud'], $ubicacion['longitud'])) {
                $this->tiendas->actualizarDatos($tienda, ['latitud' => $ubicacion['latitud'], 'longitud' => $ubicacion['longitud']]);
            }
        });

        return true;
    }

    /**
     * Pasa $traducir por cada campo de cada sección según su tipo en el esquema,
     * también dentro de las listas (los logos de la sección «Logos», por ejemplo).
     *
     * @param  list<array<string, mixed>>  $bloques
     * @return list<array<string, mixed>>
     */
    private function recorrer(array $bloques, callable $traducir): array
    {
        return array_map(function (array $bloque) use ($traducir) {
            $campos = EsquemaBloques::tipo((string) ($bloque['tipo'] ?? ''))['campos'] ?? [];
            $bloque['ajustes'] = $this->traducirCampos((array) ($bloque['ajustes'] ?? []), $campos, $traducir);

            return $bloque;
        }, $bloques);
    }

    private function traducirCampos(array $ajustes, array $campos, callable $traducir): array
    {
        foreach ($campos as $nombre => $campo) {
            if (! array_key_exists($nombre, $ajustes)) {
                continue;
            }
            $ajustes[$nombre] = $campo['tipo'] === 'lista'
                ? array_map(fn ($elemento) => is_array($elemento) ? $this->traducirCampos($elemento, $campo['campos'], $traducir) : $elemento, (array) $ajustes[$nombre])
                : $traducir($campo['tipo'], $ajustes[$nombre]);
        }

        return $ajustes;
    }

    /** categoria:12 → categoria=Vestidos. Los demás enlaces (catalogo, https://…) no cambian. */
    private function enlaceANombre(mixed $valor): mixed
    {
        if (! is_string($valor) || preg_match('/^(categoria|producto|pagina):(\d+)$/', $valor, $partes) !== 1) {
            return $valor;
        }
        $nombre = match ($partes[1]) {
            'categoria' => Categoria::whereKey($partes[2])->value('nombre'),
            'producto' => Producto::whereKey($partes[2])->value('nombre'),
            'pagina' => Pagina::whereKey($partes[2])->value('titulo'),
        };

        return $nombre === null ? 'catalogo' : "{$partes[1]}={$nombre}";
    }

    private function nombreAEnlace(mixed $valor): mixed
    {
        if (! is_string($valor) || preg_match('/^(categoria|producto|pagina)=(.+)$/s', $valor, $partes) !== 1) {
            return $valor;
        }
        $id = match ($partes[1]) {
            'categoria' => Categoria::where('nombre', $partes[2])->value('id'),
            'producto' => Producto::where('nombre', $partes[2])->value('id'),
            'pagina' => Pagina::where('titulo', $partes[2])->value('id'),
        };

        return $id === null ? 'catalogo' : "{$partes[1]}:{$id}";
    }

    /** Solo nombres que escribió guardar(): nada de rutas fuera de la carpeta. */
    private function archivo(string $carpeta, mixed $nombre): ?UploadedFile
    {
        if (! is_string($nombre) || preg_match('/^(logo|banner|bloque-\d+)\.webp$/', $nombre) !== 1) {
            return null;
        }
        $ruta = "{$carpeta}/{$nombre}";
        if (! is_file($ruta)) {
            throw new RuntimeException("Falta {$nombre} en la carpeta de apariencia.");
        }

        return new UploadedFile($ruta, $nombre, 'image/webp', null, true);
    }
}
