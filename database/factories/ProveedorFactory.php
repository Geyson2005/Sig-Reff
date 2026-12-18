<?php

namespace Database\Factories;

use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProveedorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'razon_social' => fake()->unique()->company(),
            'ruc' => fake()->unique()->numerify('20#########'),
            'nombre_contacto' => fake()->name(),
            'telefono' => fake()->numerify('073######'),
            'direccion' => fake()->streetAddress(),
            'esta_activo' => true,
        ];
    }
}