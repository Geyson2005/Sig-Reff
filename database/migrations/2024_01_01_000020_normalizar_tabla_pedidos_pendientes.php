<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pedidos_pendientes') && Schema::hasTable('pedidosPendientes')) {
            Schema::rename('pedidosPendientes', 'pedidos_pendientes');
        }
        Schema::table('pedidos_pendientes', function (Blueprint $tabla) {
            $tabla->unique('detalle_pedido_id', 'saldo_unico_por_detalle');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_pendientes', function (Blueprint $tabla) {
            $tabla->dropUnique('saldo_unico_por_detalle');
        });
    }
};
