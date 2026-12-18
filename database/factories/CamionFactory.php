<?php

namespace Database\Factories;

use App\Models\Camion;
use Illuminate\Database\Eloquent\Factories\Factory;

class CamionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placa' => strtoupper(fake()->unique()->bothify('???-###')),
            'marca' => fake()->randomElement(['Volvo', 'Scania', 'Hino', 'Isuzu']),
            'chofer_predeterminado_id' => null,
            'peso_maximo_kg' => 12000,
            'volumen_maximo_m3' => 35.5,
            'estado' => 'disponible',
        ];
    }
}