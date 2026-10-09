<?php

namespace Database\Factories;

use App\Core\Enums\EjeTramite;
use App\Core\Models\TipoTramite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tipos de trámite FICTICIOS para pruebas. El catálogo real sale de S1-01.
 *
 * @extends Factory<TipoTramite>
 */
class TipoTramiteFactory extends Factory
{
    protected $model = TipoTramite::class;

    public function definition(): array
    {
        return [
            'clave' => 'PRUEBA_'.strtoupper($this->faker->unique()->bothify('????##')),
            'nombre' => 'Trámite de prueba '.$this->faker->unique()->numberBetween(1, 9999),
            'eje' => $this->faker->randomElement(EjeTramite::cases()),
            'activo' => true,
            'dias_atencion' => 5,
        ];
    }
}
