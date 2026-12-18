<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Packing', 'descripcion' => ''],
            ['nombre' => 'Indumentaria', 'descripcion' => ''],
            ['nombre' => 'Insumos', 'descripcion' => ''],
            ['nombre' => 'Herramientas cosecha y postcosecha', 'descripcion' => ''],
        ];

        foreach ($categorias as $categoria) {
            Categoria::create($categoria);
        }
    }
}