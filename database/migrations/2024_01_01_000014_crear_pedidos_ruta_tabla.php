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
        if (Schema::hasTable('route_orders') || Schema::hasTable('pedidos_ruta')) {
            return;
        }

        Schema::create('pedidos_ruta', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('ruta_id')->constrained('rutas')->cascadeOnDelete();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $tabla->unsignedInteger('orden_secuencia')->default(0); // Orden de visita en el mapa
            $tabla->enum('estado_entrega', ['pendiente', 'entregado', 'entrega_parcial', 'rechazado'])
                    ->default('pendiente');
            $tabla->timestamps();

            $tabla->unique(['ruta_id', 'pedido_id']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('route_orders')) {
            Schema::dropIfExists('route_orders');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000014_create_route_orders_table')->delete();

            return;
        }

        Schema::dropIfExists('pedidos_ruta');
    }
};