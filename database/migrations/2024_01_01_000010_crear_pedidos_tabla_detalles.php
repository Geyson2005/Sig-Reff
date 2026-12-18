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
        if (Schema::hasTable('order_items') || Schema::hasTable('detalles_pedido')) {
            return;
        }

        Schema::create('detalles_pedido', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();

            // Todo UNSIGNED INT: nunca negativo (RNF.01)
            $tabla->unsignedInteger('cantidad_solicitada');           // Lo pedido por el cliente / IA
            $tabla->unsignedInteger('cantidad_comprometida')->default(0); // Reservado tras aprobación (RF.07)
            $tabla->unsignedInteger('cantidad_entregada')->default(0); // Entregado por el chofer (RF.11)
            $tabla->unsignedInteger('cantidad_rechazada')->default(0);  // Rechazado en finca (RF.10)

            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items')) {
            Schema::dropIfExists('order_items');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000010_create_orders_table_items')->delete();

            return;
        }

        Schema::dropIfExists('detalles_pedido');
    }
};