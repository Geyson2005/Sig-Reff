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
        if (Schema::hasTable('users') || Schema::hasTable('usuarios')) {
            return;
        }

        Schema::create('usuarios', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 150);
            $tabla->string('email', 150)->unique();
            $tabla->timestamp('email_verified_at')->nullable();
            $tabla->string('password');
            $tabla->enum('rol', ['gerencia', 'encargado', 'chofer'])->index();
            $tabla->string('telefono', 20)->nullable();
            $tabla->boolean('esta_activo')->default(true);
            $tabla->rememberToken();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::dropIfExists('users');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '0001_01_01_000000_create_users_table')->delete();

            return;
        }

        Schema::dropIfExists('usuarios');
    }
};
