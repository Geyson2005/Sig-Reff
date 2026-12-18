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
        if (Schema::hasTable('delivery_proofs') || Schema::hasTable('comprobantes_entrega')) {
            return;
        }

        Schema::create('comprobantes_entrega', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $tabla->foreignId('ruta_id')->constrained('rutas')->cascadeOnDelete();
            $tabla->foreignId('chofer_id')->constrained('usuarios')->restrictOnDelete();

            $tabla->string('ruta_foto', 255); // Foto de la guía sellada/firmada (RF.11, obligatoria)
            $tabla->timestamp('entregado_en');
            $tabla->decimal('latitud_gps', 10, 7)->nullable();
            $tabla->decimal('longitud_gps', 10, 7)->nullable();
            $tabla->text('notas')->nullable();

            // Bandera para el Dashboard Ámbar (RF.13)
            $tabla->boolean('tiene_rechazo_parcial')->default(false);

            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('delivery_proofs')) {
            Schema::dropIfExists('delivery_proofs');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000015_create_delivery_proofs_table')->delete();

            return;
        }

        Schema::dropIfExists('comprobantes_entrega');
    }
};