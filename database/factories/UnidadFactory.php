<?php

namespace Database\Factories;

use App\Models\Unidad;
use Illuminate\Database\Eloquent\Factories\Factory;

class UnidadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => 'Unidad ' . fake()->unique()->numerify('#####'),
            'abreviatura' => strtoupper(fake()->unique()->lexify('???')),
        ];
    }
}