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
        if (Schema::hasTable('clients') || Schema::hasTable('clientes')) {
            return;
        }

        Schema::create('clientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('razon_social', 200);
            $tabla->string('ruc', 15)->nullable()->unique();
            $tabla->string('direccion', 255)->nullable();
            $tabla->decimal('latitud', 10, 7)->nullable();
            $tabla->decimal('longitud', 10, 7)->nullable();
            $tabla->string('telefono', 20)->nullable();
            $tabla->string('numero_whatsapp', 20)->nullable()->index();
            $tabla->boolean('esta_activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('clients')) {
            Schema::dropIfExists('clients');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000002_create_clients_table')->delete();

            return;
        }

        Schema::dropIfExists('clientes');
    }
};