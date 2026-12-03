<?php

namespace App\Console\Commands;

use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Baja de un banco de fotos libres (Pixabay o Pexels) una foto por producto y
 * por categoría principal de la demostración, y la guarda en el repositorio,
 * cuadrada de 800 px en WebP, con el crédito del autor. Se corre una sola vez en desarrollo, con la
 * llave en .env; después las fotos viajan con el código y el cargador las sube
 * al almacén. La llave nunca se muestra ni se registra (Pixabay la lleva en la
 * URL, así que tampoco se muestra el mensaje crudo de ninguna excepción).
 */
class BajarFotosDemostracion extends Command
{
    protected $signature = 'demo:fotos
        {--forzar : Vuelve a bajar las que ya existen}
        {--fuente= : pixabay o pexels; por defecto, la que tenga llave en .env (primero Pixabay)}';

    protected $description = 'Baja de Pixabay o Pexels las fotos de los productos de demostración (solo desarrollo)';

    private const LADO = 800;

    /** @var array<string, true> Páginas de las fotos ya usadas, para no repetir. */
    private array $usadas = [];

    private const FUENTES = [
        'pixabay' => ['nombre' => 'Pixabay', 'variable' => 'PIXABAY_API_KEY', 'sitio' => 'https://pixabay.com/api/docs/'],
        'pexels' => ['nombre' => 'Pexels', 'variable' => 'PEXELS_API_KEY', 'sitio' => 'https://www.pexels.com/api/'],
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Solo en desarrollo: las fotos se guardan en el repositorio.');

            return self::FAILURE;
        }

        $fuente = $this->elegirFuente();
        if ($fuente === null) {
            return self::FAILURE;
        }
        $datos = self::FUENTES[$fuente];
        $llave = (string) config("services.{$fuente}.llave");
        $this->info("Bajando de {$datos['nombre']}.");

        $carpeta = DatosDemostracion::carpetaFotos();
        $creditos = is_file($carpeta.'/creditos.json') ? json_decode((string) file_get_contents($carpeta.'/creditos.json'), true) : [];
        $nuevas = 0;
        $fallas = 0;
        $detenido = null;

        // Las fotos que se quedan no se repiten en otro producto.
        if (! $this->option('forzar')) {
            foreach ($creditos as $archivo => $credito) {
                if (is_file($carpeta.'/'.$archivo)) {
                    $this->usadas[$credito['pagina']] = true;
                }
            }
        }

        foreach ($this->fotosPorBajar() as [$slug, $nombre, $ruta, $consulta]) {
            if (is_file($ruta) && ! $this->option('forzar')) {
                continue;
            }

            try {
                $foto = $this->buscar($fuente, $llave, $consulta);
                $bytes = (string) $this->cliente(30)->get($foto['imagen'])->throw()->body();
                @mkdir(dirname($ruta), 0775, true);
                $this->guardar($bytes, $ruta);
                $creditos[Str::after($ruta, $carpeta.'/')] = ['fuente' => $datos['nombre'], 'autor' => $foto['autor'], 'pagina' => $foto['pagina']];
                $this->usadas[$foto['pagina']] = true;
                $nuevas++;
                $this->line("  {$slug}: {$nombre}");
            } catch (ConnectionException $e) {
                // Falla de entorno: seguir solo repetiría el mismo error con cada foto.
                $detenido = $this->esDeCertificado($e)
                    ? "No hay conexión segura con {$datos['nombre']}: el PHP de esta máquina no tiene certificados raíz. "
                        .'Apunte curl.cainfo y openssl.cafile de php.ini a un archivo cacert.pem y vuelva a intentar.'
                    : "Se cortó la conexión con {$datos['nombre']} tres veces seguidas (red lenta o caída). "
                        .'Vuelva a correrlo: sigue donde quedó.';
                break;
            } catch (RequestException $e) {
                if ($this->llaveRechazada($e->response)) {
                    $detenido = "{$datos['nombre']} rechazó la llave (HTTP {$e->response->status()}). Revise {$datos['variable']} en .env: "
                        ."debe ser la llave completa de {$datos['sitio']}, sin espacios ni comillas.";
                    break;
                }
                if ($e->response->status() === 429) {
                    $detenido = "Se alcanzó el límite de peticiones de {$datos['nombre']}. Espere un minuto y vuelva a correrlo: sigue donde quedó.";
                    break;
                }
                $fallas++;
                $this->warn("  {$slug}: {$nombre} — no se pudo bajar (HTTP {$e->response->status()}).");
            } catch (Throwable $e) {
                $fallas++;
                // Sin el mensaje crudo: podría traer la petición con la llave.
                $this->warn("  {$slug}: {$nombre} — no se pudo bajar (".class_basename($e).').');
            }

            Sleep::usleep(250_000); // Respeto al límite de la API.
        }

        if ($nuevas > 0) {
            ksort($creditos);
            file_put_contents($carpeta.'/creditos.json', json_encode($creditos, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }

        if ($detenido !== null) {
            $this->error($detenido);

            return self::FAILURE;
        }

        $this->info($fallas === 0 ? "Listo: {$nuevas} fotos nuevas. Revise las fotos antes de hacer commit." : "Terminó con {$fallas} fallas; vuelva a correrlo para reintentar solo esas.");

        return $fallas === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Una foto por producto y una por categoría principal de cada tienda.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}> [tienda, nombre, ruta, búsqueda]
     */
    private function fotosPorBajar(): array
    {
        $fotos = [];
        foreach (DatosDemostracion::CATALOGOS as $slug => $catalogo) {
            foreach (array_merge($catalogo['productos'], $catalogo['combinados']) as $fila) {
                $fotos[] = [$slug, $fila[0], PreparadorTiendaDemostracion::rutaFoto($slug, $fila[0]), DatosDemostracion::FOTOS[$fila[0]] ?? $fila[0]];
            }
            foreach (array_keys($catalogo['categorias']) as $categoria) {
                $fotos[] = [$slug, $categoria, PreparadorTiendaDemostracion::rutaFotoCategoria($slug, $categoria), DatosDemostracion::FOTOS_CATEGORIAS[$categoria] ?? $categoria];
            }
        }

        return $fotos;
    }

    /** La fuente pedida con --fuente, o la primera con llave en .env. */
    private function elegirFuente(): ?string
    {
        $pedida = $this->option('fuente');
        if ($pedida !== null && ! isset(self::FUENTES[$pedida])) {
            $this->error('Fuente desconocida. Use --fuente=pixabay o --fuente=pexels.');

            return null;
        }

        foreach ($pedida !== null ? [$pedida] : array_keys(self::FUENTES) as $fuente) {
            if ((string) config("services.{$fuente}.llave") !== '') {
                return $fuente;
            }
        }

        $variables = $pedida !== null ? self::FUENTES[$pedida]['variable'] : 'PIXABAY_API_KEY o PEXELS_API_KEY';
        $this->error("Falta la llave en .env: {$variables} (gratuitas, en pixabay.com/api/docs o pexels.com/api).");

        return null;
    }

    /**
     * Cliente con reintentos para los cortes de red (tres intentos, dos
     * segundos entre uno y otro). Un error de certificado no se reintenta:
     * fallaría igual.
     */
    private function cliente(int $segundos): PendingRequest
    {
        return Http::timeout($segundos)->retry(3, 2000, fn (Throwable $e) => $e instanceof ConnectionException && ! $this->esDeCertificado($e));
    }

    /** Se lee el mensaje solo para clasificarlo; nunca se muestra (puede traer la llave). */
    private function esDeCertificado(ConnectionException $e): bool
    {
        return str_contains($e->getMessage(), 'cURL error 60') || str_contains($e->getMessage(), 'SSL certificate');
    }

    /** Pixabay responde 400 con «Invalid or missing API key»; Pexels, 401. */
    private function llaveRechazada(Response $respuesta): bool
    {
        return in_array($respuesta->status(), [401, 403], true)
            || ($respuesta->status() === 400 && str_contains($respuesta->body(), 'API key'));
    }

    /** @return array{imagen: string, autor: string, pagina: string} */
    private function buscar(string $fuente, string $llave, string $consulta): array
    {
        return $fuente === 'pixabay' ? $this->buscarEnPixabay($llave, $consulta) : $this->buscarEnPexels($llave, $consulta);
    }

    /**
     * Pixabay ordena por popularidad y acepta coincidencias a medias, así que
     * trae fotos que no tienen que ver. Se elige entre 20, con este orden de
     * preferencia: que no se haya usado ya, que sus etiquetas tengan más
     * palabras de la búsqueda y que sea una foto real de buena calidad.
     */
    private function buscarEnPixabay(string $llave, string $consulta): array
    {
        $resultados = $this->cliente(20)->get('https://pixabay.com/api/', [
            'key' => $llave,
            'q' => mb_substr($consulta, 0, 100),
            'image_type' => 'photo',
            'safesearch' => 'true',
            'per_page' => 20,
        ])->throw()->json('hits') ?? [];

        $palabras = array_filter(preg_split('/[^a-z0-9]+/', mb_strtolower($consulta)), fn (string $p) => strlen($p) > 2);
        $puntaje = function (array $r) use ($palabras): int {
            $etiquetas = mb_strtolower($r['tags'] ?? '');
            $coinciden = count(array_filter($palabras, fn (string $p) => str_contains($etiquetas, $p)));
            $real = ! ($r['isAiGenerated'] ?? false) && ! ($r['isLowQuality'] ?? false);

            return (isset($this->usadas[$r['pageURL']]) ? 0 : 1000) + $coinciden * 10 + ($real ? 1 : 0);
        };

        // sortByDesc conserva el orden de Pixabay entre empates.
        $foto = collect($resultados)->sortByDesc($puntaje)->first() ?? throw new RuntimeException('Sin resultados');

        return ['imagen' => $foto['largeImageURL'], 'autor' => $foto['user'], 'pagina' => $foto['pageURL']];
    }

    private function buscarEnPexels(string $llave, string $consulta): array
    {
        $foto = $this->cliente(20)->withHeaders(['Authorization' => $llave])
            ->get('https://api.pexels.com/v1/search', ['query' => $consulta, 'per_page' => 1, 'orientation' => 'square'])
            ->throw()->json('photos.0') ?? throw new RuntimeException('Sin resultados');

        return ['imagen' => $foto['src']['large'], 'autor' => $foto['photographer'], 'pagina' => $foto['url']];
    }

    /** Recorte cuadrado al centro, 800 px, WebP. */
    private function guardar(string $bytes, string $ruta): void
    {
        $original = imagecreatefromstring($bytes) ?: throw new RuntimeException('Imagen ilegible');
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
