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
        if (Schema::hasTable('import_items') || Schema::hasTable('detalles_importacion')) {
            return;
        }

        Schema::create('detalles_importacion', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('importacion_id')->constrained('importaciones')->cascadeOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->unsignedInteger('cantidad'); // Unidades físicas ingresadas
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('import_items')) {
            Schema::dropIfExists('import_items');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000009_create_import_items_table')->delete();

            return;
        }

        Schema::dropIfExists('detalles_importacion');
    }
};