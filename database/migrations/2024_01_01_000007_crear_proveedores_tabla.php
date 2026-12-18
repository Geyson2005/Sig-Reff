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
        if (Schema::hasTable('suppliers') || Schema::hasTable('proveedores')) {
            return;
        }

        Schema::create('proveedores', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('razon_social', 200);
            $tabla->string('ruc', 15)->nullable()->unique();
            $tabla->string('nombre_contacto', 150)->nullable();
            $tabla->string('telefono', 20)->nullable();
            $tabla->string('direccion', 255)->nullable();
            $tabla->boolean('esta_activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('suppliers')) {
            Schema::dropIfExists('suppliers');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000007_create_suppliers_table')->delete();

            return;
        }

        Schema::dropIfExists('proveedores');
    }
};