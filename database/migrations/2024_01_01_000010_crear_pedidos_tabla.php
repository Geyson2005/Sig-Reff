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
        if (Schema::hasTable('orders') || Schema::hasTable('pedidos')) {
            return;
        }

        Schema::create('pedidos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 30)->unique(); // ej: PED-2026-0001
            $tabla->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();

            $tabla->enum('origen', ['whatsapp_ocr', 'whatsapp_nlp', 'manual'])->default('manual');
            $tabla->enum('estado', [
                'pendiente_revision',      // esperando aprobación del Encargado (Pantalla Espejo)
                'aprobado',            // aprobado, stock comprometido
                'rechazado',            // rechazado por el Encargado
                'en_ruta',            // asignado a una ruta
                'entrega_parcial', // rechazo parcial en finca
                'entregado',           // entregado 100%
                'cancelado',
            ])->default('pendiente_revision')->index();

            $tabla->string('ruta_archivo_original', 255)->nullable(); // Imagen/PDF original (RF.03)
            $tabla->text('texto_original_ocr')->nullable(); // Texto extraído por IA

            $tabla->foreignId('aprobado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabla->timestamp('aprobado_en')->nullable();

            $tabla->decimal('latitud_entrega', 10, 7)->nullable();
            $tabla->decimal('longitud_entrega', 10, 7)->nullable();

            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::dropIfExists('orders');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000010_create_orders_table')->delete();

            return;
        }

        Schema::dropIfExists('pedidos');
    }
};