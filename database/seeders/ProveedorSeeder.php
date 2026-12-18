<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    public function run(): void
    {
        Proveedor::create([
            'razon_social' => 'Agroindustrias del Norte S.A.C.',
            'ruc' => '20458796321',
            'nombre_contacto' => 'Pedro Salazar',
            'telefono' => '073456789',
            'direccion' => 'Km 15 Carretera Piura - Sullana',
            'esta_activo' => true,
        ]);

        Proveedor::create([
            'razon_social' => 'Empaques Industriales Perú E.I.R.L.',
            'ruc' => '20512378945',
            'nombre_contacto' => 'Rosa Chunga',
            'telefono' => '073987654',
            'direccion' => 'Av. Sánchez Cerro 1200, Piura',
            'esta_activo' => true,
        ]);
    }
}