<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalles_pedido', function (Blueprint $tabla) {
            // Reingreso físico de lo devuelto por el cliente (RF.13, HU20).
            // Una devolución está "por reingresar" mientras cantidad_rechazada > 0 y reingresado_en sea nulo.
            $tabla->unsignedInteger('cantidad_reingresada')->default(0)->after('cantidad_rechazada');
            $tabla->timestamp('reingresado_en')->nullable()->after('cantidad_reingresada');
            $tabla->foreignId('reingresado_por')->nullable()->after('reingresado_en')->constrained('usuarios')->nullOnDelete();
            $tabla->string('nota_reingreso', 255)->nullable()->after('reingresado_por');

            $tabla->index('reingresado_en');
        });
    }

    public function down(): void
    {
        Schema::table('detalles_pedido', function (Blueprint $tabla) {
            $tabla->dropForeign(['reingresado_por']);
            $tabla->dropIndex(['reingresado_en']);
            $tabla->dropColumn(['cantidad_reingresada', 'reingresado_en', 'reingresado_por', 'nota_reingreso']);
        });
    }
};
