<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/** Las tareas que deben correr solas. Si alguien quita una de routes/console.php, falla aquí. */
class TareasProgramadasTest extends TestCase
{
    public function test_las_imagenes_huerfanas_se_borran_cada_dia(): void
    {
        $tarea = $this->tarea('imagenes:huerfanas');

        $this->assertStringContainsString('--confirmar', $tarea->command);
        $this->assertSame('30 4 * * *', $tarea->expression);
    }

    private function tarea(string $comando): Event
    {
        $tarea = collect(app(Schedule::class)->events())
            ->first(fn ($evento) => str_contains((string) $evento->command, $comando));

        $this->assertNotNull($tarea, "La tarea {$comando} no está programada.");

        return $tarea;
    }
}
