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
        if (Schema::hasTable('products') || Schema::hasTable('productos')) {
            return;
        }

        Schema::create('productos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('sku', 40)->unique();
            $tabla->string('nombre', 200);

            $tabla->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $tabla->foreignId('unidad_id')->constrained('unidades')->restrictOnDelete();

            $tabla->decimal('peso_unitario_kg', 8, 3)->default(0);
            $tabla->decimal('volumen_unitario_m3', 8, 4)->default(0);
            $tabla->text('descripcion')->nullable();

            // RNF.01 - UNSIGNED INT obligatorio: nunca stock negativo a nivel de motor de BD
            $tabla->unsignedInteger('existencias_actuales')->default(0);   // Stock físico total en almacén
            $tabla->unsignedInteger('existencias_comprometidas')->default(0); // Reservado por pedidos aprobados
            $tabla->unsignedInteger('existencias_minimas')->default(0);

            $tabla->boolean('esta_activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::dropIfExists('products');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000005_create_products_table')->delete();

            return;
        }

        Schema::dropIfExists('productos');
    }
};