<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsuarioFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Reff2026!'),
            'rol' => 'encargado',
            'telefono' => fake()->numerify('9########'),
            'esta_activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function gerencia(): static
    {
        return $this->state(fn () => ['rol' => 'gerencia']);
    }

    public function encargado(): static
    {
        return $this->state(fn () => ['rol' => 'encargado']);
    }

    public function chofer(): static
    {
        return $this->state(fn () => ['rol' => 'chofer']);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['esta_activo' => false]);
    }
}