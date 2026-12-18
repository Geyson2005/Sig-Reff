<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Unidad;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $insumos = Categoria::where('nombre', 'Insumos')->first();
        $indumentaria = Categoria::where('nombre', 'Indumentaria')->first();
        $packing = Categoria::where('nombre', 'Packing')->first();

        $caja = Unidad::where('abreviatura', 'CJA')->first();
        $jaba = Unidad::where('abreviatura', 'JAB')->first();
        $unidad = Unidad::where('abreviatura', 'UND')->first();
        $kg = Unidad::where('abreviatura', 'KG')->first();

        Producto::create([
            'sku' => 'INS-001',
            'nombre' => 'Alumbre tipo 2',
            'categoria_id' => $insumos->id,
            'unidad_id' => $kg->id,
            'peso_unitario_kg' => 4.500,
            'volumen_unitario_m3' => 0.0120,
            'descripcion' => 'Caja de mango kent calibre exportación',
            'existencias_actuales' => 5000,
            'existencias_comprometidas' => 0,
            'existencias_minimas' => 500,
            'esta_activo' => true,
        ]);

        Producto::create([
            'sku'             => 'PCK-001',
            'nombre'            => 'Zuncho',
            'categoria_id'     => $packing->id,
            'unidad_id'         => $unidad->id,
            'peso_unitario_kg'  => 8.200,
            'volumen_unitario_m3'  => 0.0180,
            'descripcion'     => 'Unidad de zuncho negro',
            'existencias_actuales'   => 3000,
            'existencias_comprometidas' => 0,
            'existencias_minimas'       => 300,
            'esta_activo'       => true,
        ]);
        Producto::create([
            'sku' => 'IND-001',
            'nombre' => 'Guantes',
            'categoria_id' => $indumentaria->id,
            'unidad_id' => $unidad->id,
            'peso_unitario_kg' => 0.350,
            'volumen_unitario_m3' => 0.0350,
            'descripcion' => 'Caja de embalaje estándar',
            'existencias_actuales' => 100,
            'existencias_comprometidas' => 0,
            'existencias_minimas' => 1000,
            'esta_activo' => true,
        ]);
    }
}