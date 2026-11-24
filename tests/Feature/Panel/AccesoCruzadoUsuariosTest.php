<?php

namespace Tests\Feature\Panel;

use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 1: un acceso cruzado entre tiendas recibe 403.
 */
class AccesoCruzadoUsuariosTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_el_listado_solo_muestra_usuarios_de_la_propia_tienda(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoA = $this->crearEmpleado($duenoA->tienda, ['name' => 'Ana de la tienda A']);
        $duenoB = $this->crearDueno();
        $empleadoB = $this->crearEmpleado($duenoB->tienda, ['name' => 'Bruno de la tienda B']);

        $this->actingAs($duenoA)
            ->get(route('panel.usuarios.index'))
            ->assertOk()
            ->assertSee($empleadoA->nombre)
            ->assertDontSee($empleadoB->nombre)
            ->assertDontSee($duenoB->email);
    }

    public function test_editar_un_usuario_de_otra_tienda_recibe_403(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoB = $this->crearEmpleado($this->crearDueno()->tienda);

        $this->actingAs($duenoA)
            ->get(route('panel.usuarios.edit', $empleadoB))
            ->assertForbidden()
            ->assertDontSee($empleadoB->email);
    }

    public function test_actualizar_un_usuario_de_otra_tienda_recibe_403_y_no_cambia_nada(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoB = $this->crearEmpleado($this->crearDueno()->tienda, ['name' => 'Original']);

        $this->actingAs($duenoA)
            ->put(route('panel.usuarios.update', $empleadoB), [
                'nombre' => 'Secuestrado',
                'rol' => RolUsuario::Empleado->value,
                'activo' => '0',
            ])
            ->assertForbidden();

        $empleadoB->refresh();
        $this->assertSame('Original', $empleadoB->nombre);
        $this->assertTrue($empleadoB->activo);
    }

    public function test_el_acceso_denegado_queda_en_auditoria(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoB = $this->crearEmpleado($this->crearDueno()->tienda);

        $this->actingAs($duenoA)->get(route('panel.usuarios.edit', $empleadoB))->assertForbidden();

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::AccesoDenegado)->sole();
        $this->assertSame($duenoA->id, $registro->actor_id);
        $this->assertSame($duenoA->tienda_id, $registro->tienda_id);
        $this->assertSame('panel.usuarios.edit', $registro->datos['ruta']);
    }

    public function test_el_dueno_si_puede_editar_a_su_empleado(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoA = $this->crearEmpleado($duenoA->tienda);

        $this->actingAs($duenoA)
            ->get(route('panel.usuarios.edit', $empleadoA))
            ->assertOk()
            ->assertSee($empleadoA->email);
    }

    public function test_un_empleado_no_administra_usuarios(): void
    {
        $duenoA = $this->crearDueno();
        $empleadoA = $this->crearEmpleado($duenoA->tienda);

        $this->actingAs($empleadoA)->get(route('panel.usuarios.index'))->assertForbidden();
    }

    public function test_la_tienda_de_otro_comercio_no_se_puede_editar_por_formulario(): void
    {
        $duenoA = $this->crearDueno();
        $tiendaB = $this->crearDueno()->tienda;
        $nombreOriginalB = $tiendaB->nombre;

        // Aunque el formulario mande un tienda_id ajeno, se usa la del usuario.
        $this->actingAs($duenoA)
            ->put(route('panel.tienda.update'), [
                'tienda_id' => $tiendaB->id,
                'nombre' => 'Nombre nuevo de A',
                'email' => 'contacto@a.test',
                'regimen_fiscal' => 'general',
                'telefono' => '22223333',
            ])
            ->assertRedirect(route('panel.tienda.edit'));

        $this->assertSame('Nombre nuevo de A', $duenoA->tienda->refresh()->nombre);
        $this->assertSame($nombreOriginalB, $tiendaB->refresh()->nombre);
    }
}
