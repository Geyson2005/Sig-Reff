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
        if (Schema::hasTable('backorders') || Schema::hasTable('pedidos_pendientes')) {
            return;
        }

        Schema::create('pedidosPendientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('detalle_pedido_id')->constrained('detalles_pedido')->cascadeOnDelete();
            $tabla->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();

            $tabla->unsignedInteger('cantidad_pendiente'); // RF.14

            $tabla->enum('estado', ['pendiente', 'reprogramado', 'cancelado'])->default('pendiente');
            $tabla->foreignId('pedido_reprogramado_id')->nullable()->constrained('pedidos')->nullOnDelete();

            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('backorders')) {
            Schema::dropIfExists('backorders');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000016_create_backorders_table')->delete();

            return;
        }

        Schema::dropIfExists('pedidosPendientes');
    }
};