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
        if (Schema::hasTable('routes') || Schema::hasTable('rutas')) {
            return;
        }

        Schema::create('rutas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique(); // ej: RUT-2026-0001
            $tabla->foreignId('camion_id')->constrained('camiones')->restrictOnDelete();
            $tabla->foreignId('chofer_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabla->date('fecha_ruta');
            $tabla->enum('estado', ['planificada', 'en_curso', 'completada', 'cancelado'])->default('planificada');

            // Acumuladores para la barra de progreso volumétrico (RF.09)
            $tabla->decimal('peso_actual_kg', 10, 2)->default(0);
            $tabla->decimal('volumen_actual_m3', 10, 3)->default(0);

            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('routes')) {
            Schema::dropIfExists('routes');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000013_create_routes_table')->delete();

            return;
        }

        Schema::dropIfExists('rutas');
    }
};