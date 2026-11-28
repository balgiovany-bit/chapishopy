<?php

namespace Database\Factories;

use App\Enums\TonoComunicado;
use App\Models\Comunicado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Comunicado> */
class ComunicadoFactory extends Factory
{
    protected $model = Comunicado::class;

    public function definition(): array
    {
        return [
            'titulo' => 'Novedad de la plataforma',
            'cuerpo' => 'Ya puede ordenar las secciones de su portada.',
            'tono' => TonoComunicado::Info,
            'visible_desde' => now()->subHour(),
            'visible_hasta' => now()->addWeek(),
        ];
    }
}
