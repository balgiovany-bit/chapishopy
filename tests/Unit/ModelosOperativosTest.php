<?php

namespace Tests\Unit;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Un modelo nuevo sin el trait de ámbito es una fuga esperando a ocurrir.
 * Esta prueba falla si alguien agrega un modelo a app/Models sin el trait y
 * sin justificarlo en la lista de excepciones.
 */
class ModelosOperativosTest extends TestCase
{
    /**
     * Modelos que NO son operativos de una tienda, con la razón.
     * Agregar aquí exige justificarlo en la revisión del cambio.
     */
    private const EXCEPCIONES = [
        'App\Models\Tienda' => 'Es el ámbito mismo.',
        'App\Models\User' => 'Fuente de la tienda activa del panel; aislado por relación y UserPolicy.',
        'App\Models\AdministradorPlataforma' => 'Guard de plataforma, sin tienda.',
        'App\Models\Plan' => 'Catálogo común de la plataforma.',
        'App\Models\Departamento' => 'Catálogo nacional compartido.',
        'App\Models\Municipio' => 'Catálogo nacional compartido.',
        'App\Models\Suscripcion' => 'La administra la plataforma; la tienda la lee por su relación.',
        'App\Models\Impersonacion' => 'Bitácora de plataforma.',
        'App\Models\RegistroAuditoria' => 'Bitácora de plataforma; incluye eventos sin tienda.',
        'App\Models\SolicitudSoporte' => 'Registro de plataforma (autorizado el 27/11/2026): bandeja común del equipo; la tienda llega por su relación y SolicitudSoportePolicy.',
        'App\Models\MensajeSoporte' => 'Hereda el acceso de su solicitud de soporte.',
        'App\Models\Comunicado' => 'Aviso de la plataforma a todas las tiendas; no es dato de ninguna.',
        'App\Models\CobroSuscripcion' => 'Registro de finanzas de la plataforma (aprobado el 02/12/2026): lo que la plataforma cobra a la tienda; solo el superadministrador.',
        'App\Models\GastoPlataforma' => 'Gasto de la plataforma (aprobado el 02/12/2026); no pertenece a ninguna tienda.',
        'App\Models\Notificacion' => 'Aviso de la campanita (aprobado el 02/12/2026): pertenece a su destinatario (User o AdministradorPlataforma) y solo se consulta por esa relación.',
        'App\Models\SesionAcceso' => 'Historial de inicios de sesión (aprobado el 03/12/2026, panel y plataforma): pertenece a su usuario por guard y usuario_id, y solo se consulta por sesionesAcceso() del usuario autenticado.',
    ];

    public function test_todo_modelo_operativo_lleva_el_trait_de_ambito(): void
    {
        $faltantes = [];

        foreach ($this->modelos() as $clase) {
            if (array_key_exists($clase, self::EXCEPCIONES)) {
                continue;
            }

            if (! in_array(PerteneceATienda::class, $this->traitsDe($clase), true)) {
                $faltantes[] = $clase;
            }
        }

        $this->assertSame([], $faltantes, 'Modelos operativos sin PerteneceATienda: '.implode(', ', $faltantes));
    }

    public function test_ningun_modelo_operativo_permite_asignar_tienda_id(): void
    {
        foreach ($this->modelos() as $clase) {
            $modelo = (new ReflectionClass($clase))->newInstanceWithoutConstructor();
            $fillable = (new ReflectionClass($clase))->getProperty('fillable')->getValue($modelo);

            $this->assertNotContains('tienda_id', $fillable, "{$clase} no debe tener tienda_id en \$fillable.");
            $this->assertNotSame([], $fillable, "{$clase} debe declarar \$fillable explícito.");
        }
    }

    public function test_las_excepciones_siguen_existiendo(): void
    {
        foreach (array_keys(self::EXCEPCIONES) as $clase) {
            $this->assertTrue(class_exists($clase), "La excepción {$clase} ya no existe; quítela de la lista.");
        }
    }

    /** @return list<class-string<Model>> */
    private function modelos(): array
    {
        $clases = [];
        $directorio = dirname(__DIR__, 2).'/app/Models';

        foreach (glob($directorio.'/*.php') as $archivo) {
            $clase = 'App\\Models\\'.basename($archivo, '.php');

            if (class_exists($clase) && is_subclass_of($clase, Model::class)) {
                $clases[] = $clase;
            }
        }

        return $clases;
    }

    private function traitsDe(string $clase): array
    {
        $traits = [];

        do {
            $traits = array_merge($traits, class_uses($clase));
        } while ($clase = get_parent_class($clase));

        return array_keys($traits);
    }
}
