<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        $tablaMigraciones = config('database.migrations.table', 'migrations');

        return ! \Illuminate\Support\Facades\DB::table($tablaMigraciones)
            ->where('migration', pathinfo(__FILE__, PATHINFO_FILENAME))
            ->exists();
    }

    public function up(): void
    {
        if (Schema::hasTable('trucks') || Schema::hasTable('camiones')) {
            return;
        }

        Schema::create('camiones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('placa', 15)->unique();
            $tabla->string('marca', 50)->nullable();
            $tabla->foreignId('chofer_predeterminado_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabla->decimal('peso_maximo_kg', 10, 2); // Capacidad máxima de peso
            $tabla->decimal('volumen_maximo_m3', 10, 3);  // Capacidad máxima de volumen
            $tabla->enum('estado', ['disponible', 'en_ruta', 'mantenimiento'])->default('disponible');
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('trucks')) {
            Schema::dropIfExists('trucks');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000012_create_trucks_table')->delete();

            return;
        }

        Schema::dropIfExists('camiones');
    }
};