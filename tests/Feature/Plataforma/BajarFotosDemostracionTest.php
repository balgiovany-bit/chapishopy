<?php

namespace Tests\Feature\Plataforma;

use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * demo:fotos. El 03/12/2026 corrió completo sin bajar ni una foto y solo
 * decía «ConnectionException»: faltaban certificados en el PHP del equipo y
 * la llave era de Pixabay, no de Pexels. Ahora baja de Pixabay o de Pexels,
 * según la llave que haya; ante una falla de entorno se detiene en la
 * primera petición y dice qué revisar. Escribe en una carpeta temporal,
 * nunca en la del repositorio.
 */
class BajarFotosDemostracionTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        config(['services.pixabay.llave' => null, 'services.pexels.llave' => null]);

        $this->carpeta = sys_get_temp_dir().'/chapishopy-fotos-'.uniqid();
        $this->app->useDatabasePath($this->carpeta);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function imagen(): string
    {
        return UploadedFile::fake()->image('foto.jpg', 1200, 800)->getContent();
    }

    public function test_sin_ninguna_llave_dice_cuales_sirven(): void
    {
        Http::fake();

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('PIXABAY_API_KEY')
            ->assertFailed();

        Http::assertNothingSent();
    }

    /**
     * Cada búsqueda devuelve, en este orden: una popular que no tiene que ver,
     * una hecha con IA, una compartida por todas las búsquedas y una propia.
     */
    private function bancoDePixabay(): void
    {
        $foto = fn (string $id, string $etiquetas, string $autor, bool $ia = false) => [
            'largeImageURL' => "https://pixabay.com/get/{$id}.jpg", 'pageURL' => "https://pixabay.com/photos/{$id}/",
            'tags' => $etiquetas, 'user' => $autor, 'isAiGenerated' => $ia, 'isLowQuality' => false,
        ];
        Http::fake(function (Request $peticion) use ($foto) {
            if (str_contains($peticion->url(), '/get/')) {
                return Http::response($this->imagen());
            }
            $consulta = $peticion['q'];
            $id = md5($consulta);

            return Http::response(['hits' => [
                $foto('popular', 'woman, christmas, costume', 'Popular'),
                $foto("ia-{$id}", $consulta, 'Maquina', ia: true),
                $foto('compartida', $consulta, 'Compartida'),
                $foto("real-{$id}", $consulta, 'Fotografa'),
            ]]);
        });
    }

    public function test_baja_de_pixabay_la_foto_real_que_coincide_sin_repetir_y_guarda_el_credito(): void
    {
        config(['services.pixabay.llave' => '1234567-llavedeprueba']);
        $this->bancoDePixabay();

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('Pixabay')
            ->doesntExpectOutputToContain('1234567-llavedeprueba')
            ->assertSuccessful();

        // Una por producto y una por categoría principal.
        $total = collect(DatosDemostracion::CATALOGOS)->sum(fn ($c) => count($c['productos']) + count($c['combinados']) + count($c['categorias']));
        $fotos = File::allFiles($this->carpeta.'/demo/fotos');
        $this->assertCount($total + 1, $fotos); // más creditos.json
        $this->assertFileExists($this->carpeta.'/demo/fotos/armeria-el-quetzal/categorias/armas.webp');

        $creditos = collect(json_decode(File::get($this->carpeta.'/demo/fotos/creditos.json'), true));
        $this->assertArrayHasKey('moda-la-ceiba/categorias/calzado.webp', $creditos);
        $this->assertSame('Pixabay', $creditos->first()['fuente']);
        $this->assertSame($total, $creditos->pluck('pagina')->unique()->count(), 'Ninguna foto se repite.');
        $this->assertSame(1, $creditos->where('autor', 'Compartida')->count());
        $this->assertSame($total - 1, $creditos->where('autor', 'Fotografa')->count());

        Http::assertNotSent(fn (Request $peticion) => str_contains($peticion->url(), '/get/ia-') || str_contains($peticion->url(), '/get/popular'));
        Http::assertSent(fn (Request $peticion) => str_contains($peticion->url(), 'pixabay.com/api/') && $peticion['safesearch'] === 'true');

        $foto = collect($fotos)->first(fn ($archivo) => $archivo->getExtension() === 'webp');
        $this->assertSame(800, imagesx(imagecreatefromwebp($foto->getPathname())), 'Cuadrada de 800 px en WebP.');
    }

    public function test_pixabay_con_la_llave_invalida_se_detiene(): void
    {
        config(['services.pixabay.llave' => 'llave-mala']);
        Http::fake(['pixabay.com/*' => Http::response('[ERROR 400] Invalid or missing API key', 400)]);

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('Pixabay rechazó la llave')
            ->assertFailed();

        Http::assertSentCount(1);
        $this->assertDirectoryDoesNotExist($this->carpeta.'/demo/fotos');
    }

    public function test_una_llave_de_pexels_rechazada_detiene_todo_en_la_primera_peticion(): void
    {
        config(['services.pexels.llave' => 'llave-de-prueba']);
        Http::fake(['api.pexels.com/*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('Pexels rechazó la llave')
            ->doesntExpectOutputToContain('llave-de-prueba')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_sin_certificados_explica_como_arreglarlo_sin_reintentar(): void
    {
        config(['services.pixabay.llave' => '1234567-llavedeprueba']);
        Http::fake(['*' => Http::failedConnection('cURL error 60: SSL certificate problem: unable to get local issuer certificate')]);

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('curl.cainfo')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_un_corte_de_red_se_reintenta_y_luego_pide_volver_a_correrlo(): void
    {
        config(['services.pixabay.llave' => '1234567-llavedeprueba']);
        Http::fake(['*' => Http::failedConnection('cURL error 28: Operation timed out after 20001 milliseconds')]);

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('Se cortó la conexión')
            ->doesntExpectOutputToContain('curl.cainfo')
            ->assertFailed();

        Http::assertSentCount(3);
    }

    public function test_el_limite_de_peticiones_guarda_lo_bajado_y_se_detiene(): void
    {
        config(['services.pixabay.llave' => '1234567-llavedeprueba']);
        $real = ['largeImageURL' => 'https://pixabay.com/get/real.jpg', 'pageURL' => 'https://pixabay.com/real/', 'user' => 'Fotografa', 'isAiGenerated' => false, 'isLowQuality' => false];
        Http::fake([
            'pixabay.com/api/*' => Http::sequence()->push(['hits' => [$real]])->push('Too many requests', 429),
            'pixabay.com/get/*' => Http::response($this->imagen()),
        ]);

        $this->artisan('demo:fotos')
            ->expectsOutputToContain('límite')
            ->assertFailed();

        $this->assertCount(1, json_decode(File::get($this->carpeta.'/demo/fotos/creditos.json'), true));
    }

    public function test_elegir_una_fuente_desconocida_se_rechaza(): void
    {
        Http::fake();

        $this->artisan('demo:fotos', ['--fuente' => 'google'])->assertFailed();

        Http::assertNothingSent();
    }
}
