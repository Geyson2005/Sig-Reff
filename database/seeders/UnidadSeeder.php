<?php

namespace Database\Seeders;

use App\Models\Unidad;
use Illuminate\Database\Seeder;

class UnidadSeeder extends Seeder
{
    public function run(): void
    {
        $unidades = [
            ['nombre' => 'Caja', 'abreviatura' => 'CJA'],
            ['nombre' => 'Jaba', 'abreviatura' => 'JAB'],
            ['nombre' => 'Pallet', 'abreviatura' => 'PLT'],
            ['nombre' => 'Kilogramo', 'abreviatura' => 'KG'],
            ['nombre' => 'Unidad', 'abreviatura' => 'UND'],
            ['nombre' => 'Saco', 'abreviatura' => 'SAC'],
        ];

        foreach ($unidades as $unidad) {
            Unidad::create($unidad);
        }
    }
}