<?php

namespace Tests\Feature\Vitrina;

use App\Enums\FuncionPlan;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\NormalizadorBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Tests\TestCase;

/** Lo que llega del editor pasa por el esquema: nada de más, nada fuera de su lugar. */
class NormalizadorBloquesTest extends TestCase
{
    private const ULID = '01kaaaaaaaaaaaaaaaaaaaaaaa';

    private function normalizar(array $bloques, int $tiendaId = 7): array
    {
        return (new NormalizadorBloques($tiendaId))->bloques($bloques);
    }

    public function test_descarta_tipos_y_campos_que_no_existen(): void
    {
        $bloques = $this->normalizar([
            ['tipo' => 'script', 'ajustes' => []],
            ['tipo' => 'portada', 'ajustes' => ['titulo' => 'Hola', 'onclick' => 'alert(1)', 'clase' => 'x']],
            'no soy un bloque',
        ]);

        $this->assertCount(1, $bloques);
        $this->assertSame('portada', $bloques[0]['tipo']);
        $this->assertSame('Hola', $bloques[0]['ajustes']['titulo']);
        $this->assertArrayNotHasKey('onclick', $bloques[0]['ajustes']);
        $this->assertSame(array_keys(EsquemaBloques::tipo('portada')['campos']), array_keys($bloques[0]['ajustes']));
    }

    public function test_los_textos_se_recortan_y_pierden_los_caracteres_de_control_pero_no_los_validos(): void
    {
        [$bloque] = $this->normalizar([['tipo' => 'portada', 'ajustes' => [
            'titulo' => "  Menos de <Q100>\u{0007}\nhoy  ".str_repeat('x', 200),
            'subtitulo' => "Línea uno\r\n\r\n\r\n\r\nLínea dos",
        ]]]);

        $this->assertStringStartsWith('Menos de <Q100> hoy', $bloque['ajustes']['titulo']);
        $this->assertSame(90, mb_strlen($bloque['ajustes']['titulo']));
        $this->assertSame("Línea uno\n\nLínea dos", $bloque['ajustes']['subtitulo']);
    }

    public function test_opciones_numeros_y_banderas_caen_a_valores_validos(): void
    {
        [$bloque] = $this->normalizar([['tipo' => 'carrusel', 'ajustes' => [
            'altura' => 'gigante', 'oscurecer' => 999, 'segundos' => '4.4', 'automatico' => 'si',
        ]]]);

        $this->assertSame('media', $bloque['ajustes']['altura'], 'La portada nace mediana: una alta tapa los productos en el teléfono');
        $this->assertSame(80, $bloque['ajustes']['oscurecer']);
        $this->assertSame(4, $bloque['ajustes']['segundos']);
        $this->assertTrue($bloque['ajustes']['automatico'], 'Una bandera que no es booleana toma su valor por defecto');
    }

    public function test_la_portada_acepta_la_altura_baja(): void
    {
        [$bloque] = $this->normalizar([['tipo' => 'portada', 'ajustes' => ['altura' => 'baja']]]);

        $this->assertSame('baja', $bloque['ajustes']['altura']);
    }

    public function test_el_texto_de_la_portada_y_del_carrusel_va_en_medio_salvo_que_se_elija_otra_posicion(): void
    {
        [$portada, $arriba, $carrusel, $invalida] = $this->normalizar([
            ['tipo' => 'portada', 'ajustes' => ['alineacion' => 'centro']],
            ['tipo' => 'portada', 'ajustes' => ['vertical' => 'arriba']],
            ['tipo' => 'carrusel', 'ajustes' => []],
            ['tipo' => 'portada', 'ajustes' => ['vertical' => 'flotando']],
        ]);

        $this->assertSame('centro', $portada['ajustes']['vertical'], 'Una portada guardada antes de esta opción queda con el texto en medio');
        $this->assertSame('arriba', $arriba['ajustes']['vertical']);
        $this->assertSame('centro', $carrusel['ajustes']['vertical']);
        $this->assertSame('centro', $invalida['ajustes']['vertical']);
    }

    public function test_las_tarjetas_de_productos_cambian_de_tamano_y_nacen_medianas(): void
    {
        [$chicas, $sinElegir, $invalidas] = $this->normalizar([
            ['tipo' => 'productos', 'ajustes' => ['columnas' => '6']],
            ['tipo' => 'productos', 'ajustes' => []],
            ['tipo' => 'productos', 'ajustes' => ['columnas' => '9']],
        ]);

        $this->assertSame('6', $chicas['ajustes']['columnas']);
        $this->assertSame('4', $sinElegir['ajustes']['columnas']);
        $this->assertSame('4', $invalidas['ajustes']['columnas']);
    }

    public function test_solo_acepta_imagenes_de_la_misma_tienda(): void
    {
        $bloques = $this->normalizar([
            ['tipo' => 'portada', 'ajustes' => ['imagen' => 'tiendas/7/bloques/'.self::ULID]],
            ['tipo' => 'portada', 'ajustes' => ['imagen' => 'tiendas/8/bloques/'.self::ULID]],
            ['tipo' => 'portada', 'ajustes' => ['imagen' => 'tiendas/7/bloques/../../8/bloques/'.self::ULID]],
            ['tipo' => 'portada', 'ajustes' => ['imagen' => 'https://evil.test/x.png']],
        ]);

        $this->assertSame('tiendas/7/bloques/'.self::ULID, $bloques[0]['ajustes']['imagen']);
        $this->assertNull($bloques[1]['ajustes']['imagen']);
        $this->assertNull($bloques[2]['ajustes']['imagen']);
        $this->assertNull($bloques[3]['ajustes']['imagen']);
    }

    public function test_los_enlaces_son_internos_o_https(): void
    {
        $validos = ['catalogo', 'ofertas', 'whatsapp', 'categoria:12', 'pagina:3', 'producto:9', 'https://instagram.com/mi.tienda'];
        $invalidos = ['javascript:alert(1)', 'http://sitio.test', 'categoria:abc', 'categoria:0', 'https://user:clave@sitio.test',
            'https://sitio.test:8080/x', 'https://sitio.test/"onmouseover=x', '//sitio.test', 'data:text/html,hola'];

        foreach ($validos as $enlace) {
            $this->assertSame($enlace, NormalizadorBloques::enlace($enlace), $enlace);
        }
        foreach ($invalidos as $enlace) {
            $this->assertSame('', NormalizadorBloques::enlace($enlace), $enlace);
        }
    }

    public function test_las_listas_respetan_su_minimo_y_su_maximo(): void
    {
        [$vacia, $larga] = $this->normalizar([
            ['tipo' => 'carrusel', 'ajustes' => ['diapositivas' => []]],
            ['tipo' => 'carrusel', 'ajustes' => ['diapositivas' => array_fill(0, 9, ['titulo' => 'Uno'])]],
        ]);

        $this->assertNotEmpty($vacia['ajustes']['diapositivas'], 'Debajo del mínimo vuelve a la de por defecto');
        $this->assertCount(5, $larga['ajustes']['diapositivas']);
    }

    public function test_ids_repetidos_o_raros_se_reemplazan_y_hay_un_maximo_de_secciones(): void
    {
        $bloques = $this->normalizar(array_fill(0, 40, ['id' => 'repetido1', 'tipo' => 'espacio']));

        $this->assertCount(EsquemaBloques::MAXIMO_BLOQUES, $bloques);
        $this->assertSame('repetido1', $bloques[0]['id']);
        $this->assertCount(EsquemaBloques::MAXIMO_BLOQUES, array_unique(array_column($bloques, 'id')));

        [$raro] = $this->normalizar([['id' => '<script>', 'tipo' => 'espacio']]);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{6,16}$/', $raro['id']);
    }

    public function test_las_fechas_invalidas_se_descartan(): void
    {
        [$valida, $invalida] = $this->normalizar([
            ['tipo' => 'promocion', 'ajustes' => ['fecha_fin' => '2027-01-31T18:30']],
            ['tipo' => 'promocion', 'ajustes' => ['fecha_fin' => '2027-02-31T18:30']],
        ]);

        $this->assertSame('2027-01-31T18:30', $valida['ajustes']['fecha_fin']);
        $this->assertNull($invalida['ajustes']['fecha_fin']);
    }

    public function test_el_plan_basico_muestra_solo_secciones_basicas_y_hasta_seis(): void
    {
        $bloques = array_merge([['tipo' => 'carrusel'], ['tipo' => 'contacto']], array_fill(0, 9, ['tipo' => 'texto']));
        $pagina = PaginaInicio::desdeArreglo($bloques, 7);

        $basica = $pagina->limitadaA([]);
        $this->assertCount(EsquemaBloques::MAXIMO_BLOQUES_PLAN_BASICO, $basica->bloques);
        $this->assertSame(['texto'], array_values(array_unique(array_map(fn ($b) => $b->tipo, $basica->bloques))));

        $sinRedes = $pagina->limitadaA([FuncionPlan::SeccionesPortada]);
        $this->assertSame(10, count($sinRedes->bloques), 'Sin redes, el llamado a WhatsApp no se muestra');

        $completa = $pagina->limitadaA(FuncionPlan::cases());
        $this->assertCount(11, $completa->bloques);
    }
}
