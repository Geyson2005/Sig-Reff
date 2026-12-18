<?php

namespace Database\Factories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => 'Categoría ' . fake()->unique()->numerify('#####'),
            'descripcion' => fake()->sentence(),
            'esta_activo' => true,
        ];
    }
}