<?php

namespace Tests\Feature\Multitienda;

use App\Models\Tienda;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El borrado lógico entra en la llave única del slug. */
class SlugTiendaUnicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_pueden_existir_dos_tiendas_vivas_con_el_mismo_slug(): void
    {
        Tienda::factory()->create(['slug' => 'cafe-antigua']);

        $this->expectException(UniqueConstraintViolationException::class);

        Tienda::factory()->create(['slug' => 'cafe-antigua']);
    }

    public function test_una_tienda_borrada_libera_su_slug(): void
    {
        $original = Tienda::factory()->create(['slug' => 'cafe-antigua']);
        $original->delete();

        $nueva = Tienda::factory()->create(['slug' => 'cafe-antigua']);

        $this->assertTrue($nueva->exists);
        $this->assertSoftDeleted($original);
    }

    public function test_varias_tiendas_borradas_pueden_compartir_slug(): void
    {
        Tienda::factory()->create(['slug' => 'cafe-antigua'])->delete();
        Tienda::factory()->create(['slug' => 'cafe-antigua'])->delete();

        $this->assertSame(2, Tienda::onlyTrashed()->where('slug', 'cafe-antigua')->count());
    }
}
