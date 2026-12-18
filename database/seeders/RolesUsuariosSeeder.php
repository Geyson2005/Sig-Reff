<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesUsuariosSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::create([
            'nombre' => 'Julio Cesar Purizaca Fiestas',
            'email' => 'julio@reffbusiness.com',
            'password' => Hash::make('Reff2026!'),
            'rol' => 'gerencia',
            'telefono' => '956643475',
            'esta_activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Gian Nima',
            'email' => 'gian@reffbusiness.com',
            'password' => Hash::make('Reff2026!'),
            'rol' => 'encargado',
            'telefono' => '945461440',
            'esta_activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Ricardo Quispe Paulini',
            'email' => 'ricardo@reffbusiness.com',
            'password' => Hash::make('Reff2026!'),
            'rol' => 'chofer',
            'telefono' => '902417002',
            'esta_activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Jhonatan Paulini Silva',
            'email' => 'jhonatan@reffbusiness.com',
            'password' => Hash::make('Reff2026!'),
            'rol' => 'chofer',
            'telefono' => '987654324',
            'esta_activo' => true,
        ]);
    }
}