<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        Cliente::create([
            'razon_social' => 'Distribuidora Los Andes S.A.C.',
            'ruc' => '20601234567',
            'direccion' => 'Av. Grau 456, Piura',
            'latitud' => -5.1945,
            'longitud' => -80.6328,
            'telefono' => '073123456',
            'numero_whatsapp' => '+51987111222',
            'esta_activo' => true,
        ]);

        Cliente::create([
            'razon_social' => 'Mercado Mayorista Sullana E.I.R.L.',
            'ruc' => '20609876543',
            'direccion' => 'Jr. Bolognesi 789, Sullana',
            'latitud' => -4.9036,
            'longitud' => -80.6839,
            'telefono' => '073223344',
            'numero_whatsapp' => '+51987333444',
            'esta_activo' => true,
        ]);
    }
}