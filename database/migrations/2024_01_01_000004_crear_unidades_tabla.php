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
        if (Schema::hasTable('units') || Schema::hasTable('unidades')) {
            return;
        }

        Schema::create('unidades', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 50)->unique();
            $tabla->string('abreviatura', 10)->unique();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('units')) {
            Schema::dropIfExists('units');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000004_create_units_table')->delete();

            return;
        }

        Schema::dropIfExists('unidades');
    }
};