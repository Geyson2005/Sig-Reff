<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'razon_social' => fake()->unique()->company(),
            'ruc' => fake()->unique()->numerify('20#########'),
            'direccion' => fake()->streetAddress(),
            'latitud' => fake()->latitude(-6, -4),
            'longitud' => fake()->longitude(-81, -79),
            'telefono' => fake()->numerify('073######'),
            'numero_whatsapp' => '+519' . fake()->numerify('########'),
            'esta_activo' => true,
        ];
    }
}