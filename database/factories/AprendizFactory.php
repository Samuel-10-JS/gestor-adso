<?php

namespace Database\Factories;

use App\Models\Aprendiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aprendiz>
 */
class AprendizFactory extends Factory
{
    protected $model = Aprendiz::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'documento' => fake()->unique()->numerify('##########'),
            'correo' => fake()->unique()->safeEmail(),
            'ficha_id' => fake()->numberBetween(1000, 9999),
        ];
    }
}
