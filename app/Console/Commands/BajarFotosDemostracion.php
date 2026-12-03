<?php

namespace App\Console\Commands;

use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Baja de Pexels (fotos libres) una foto por producto de la demostración y la
 * guarda en el repositorio, cuadrada de 800 px en WebP, con el crédito del
 * fotógrafo. Se corre una sola vez en desarrollo, con PEXELS_API_KEY en .env;
 * después las fotos viajan con el código y el cargador las sube al almacén.
 * La llave nunca se muestra ni se registra.
 */
class BajarFotosDemostracion extends Command
{
    protected $signature = 'demo:fotos {--forzar : Vuelve a bajar las que ya existen}';

    protected $description = 'Baja de Pexels las fotos de los productos de demostración (solo desarrollo)';

    private const LADO = 800;

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Solo en desarrollo: las fotos se guardan en el repositorio.');

            return self::FAILURE;
        }

        $llave = (string) config('services.pexels.llave');
        if ($llave === '') {
            $this->error('Falta PEXELS_API_KEY en .env (llave gratuita de https://www.pexels.com/api/).');

            return self::FAILURE;
        }

        $carpeta = DatosDemostracion::carpetaFotos();
        $creditos = is_file($carpeta.'/creditos.json') ? json_decode((string) file_get_contents($carpeta.'/creditos.json'), true) : [];
        $fallas = 0;

        foreach (DatosDemostracion::CATALOGOS as $slug => $catalogo) {
            foreach (array_merge($catalogo['productos'], $catalogo['combinados']) as $fila) {
                $nombre = $fila[0];
                $ruta = PreparadorTiendaDemostracion::rutaFoto($slug, $nombre);

                if (is_file($ruta) && ! $this->option('forzar')) {
                    continue;
                }

                try {
                    $foto = $this->buscar($llave, DatosDemostracion::FOTOS[$nombre] ?? $nombre);
                    $bytes = (string) Http::timeout(30)->get($foto['src']['large'])->throw()->body();
                    @mkdir(dirname($ruta), 0775, true);
                    $this->guardar($bytes, $ruta);
                    $creditos[$slug.'/'.basename($ruta)] = ['fotografo' => $foto['photographer'], 'pagina' => $foto['url']];
                    $this->line("  {$slug}: {$nombre}");
                } catch (ConnectionException) {
                    // Falla de entorno: seguir solo repetiría el mismo error con cada foto.
                    $this->error('No hay conexión segura con Pexels. Si el PHP de esta máquina no tiene certificados raíz, '
                        .'apunte curl.cainfo y openssl.cafile de php.ini a un archivo cacert.pem y vuelva a intentar.');

                    return self::FAILURE;
                } catch (RequestException $e) {
                    if (in_array($e->response->status(), [401, 403], true)) {
                        $this->error('Pexels rechazó la llave (HTTP '.$e->response->status().'). Revise PEXELS_API_KEY en .env: '
                            .'debe ser la llave completa de https://www.pexels.com/api/, sin espacios ni comillas.');

                        return self::FAILURE;
                    }
                    $fallas++;
                    $this->warn("  {$slug}: {$nombre} — no se pudo bajar (HTTP {$e->response->status()}).");
                } catch (Throwable $e) {
                    $fallas++;
                    // Sin el mensaje crudo: podría traer la petición con su cabecera.
                    $this->warn("  {$slug}: {$nombre} — no se pudo bajar (".class_basename($e).').');
                }

                usleep(250_000); // Respeto al límite de la API.
            }
        }

        ksort($creditos);
        file_put_contents($carpeta.'/creditos.json', json_encode($creditos, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        $this->info($fallas === 0 ? 'Listo. Revise las fotos antes de hacer commit.' : "Terminó con {$fallas} fallas; vuelva a correrlo para reintentar solo esas.");

        return $fallas === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{src: array{large: string}, photographer: string, url: string} */
    private function buscar(string $llave, string $consulta): array
    {
        $respuesta = Http::timeout(20)->withHeaders(['Authorization' => $llave])
            ->get('https://api.pexels.com/v1/search', ['query' => $consulta, 'per_page' => 1, 'orientation' => 'square'])
            ->throw()->json();

        return $respuesta['photos'][0] ?? throw new \RuntimeException('Sin resultados');
    }

    /** Recorte cuadrado al centro, 800 px, WebP. */
    private function guardar(string $bytes, string $ruta): void
    {
        $original = imagecreatefromstring($bytes) ?: throw new \RuntimeException('Imagen ilegible');
        $ancho = imagesx($original);
        $alto = imagesy($original);
        $lado = min($ancho, $alto);

        $cuadrada = imagecreatetruecolor(self::LADO, self::LADO);
        imagecopyresampled($cuadrada, $original, 0, 0, intdiv($ancho - $lado, 2), intdiv($alto - $lado, 2), self::LADO, self::LADO, $lado, $lado);
        imagewebp($cuadrada, $ruta, 80);

        imagedestroy($original);
        imagedestroy($cuadrada);
    }
}
