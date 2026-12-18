<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Unidad;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sku' => 'SKU-' . fake()->unique()->numerify('#####'),
            'nombre' => 'Producto ' . fake()->unique()->numerify('#####'),
            'categoria_id' => Categoria::factory(),
            'unidad_id' => Unidad::factory(),
            'peso_unitario_kg' => 4.5,
            'volumen_unitario_m3' => 0.012,
            'descripcion' => null,
            'existencias_actuales' => 0,
            'existencias_comprometidas' => 0,
            'existencias_minimas' => 0,
            'esta_activo' => true,
        ];
    }
}