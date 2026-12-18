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
        if (Schema::hasTable('imports') || Schema::hasTable('importaciones')) {
            return;
        }

        Schema::create('importaciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique(); // ej: IMP-2026-0001
            $tabla->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete(); // Encargado que registra
            $tabla->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $tabla->date('fecha_importacion');
            $tabla->enum('estado', ['registrado', 'cancelado'])->default('registrado');
            $tabla->text('notas')->nullable();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('imports')) {
            Schema::dropIfExists('imports');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000008_create_imports_table')->delete();

            return;
        }

        Schema::dropIfExists('importaciones');
    }
};