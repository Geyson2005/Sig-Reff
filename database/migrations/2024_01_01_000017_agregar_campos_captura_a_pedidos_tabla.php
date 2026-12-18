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
        if (Schema::hasTable('orders') || Schema::hasColumn('pedidos', 'creado_por')) {
            return;
        }

        Schema::table('pedidos', function (Blueprint $tabla) {
            $tabla->foreignId('creado_por')->nullable()->after('cliente_id')->constrained('usuarios')->nullOnDelete();
            $tabla->string('mensaje_origen_id', 128)->nullable()->unique()->after('origen'); // evita duplicar reintentos de WhatsApp
            $tabla->text('notas')->nullable()->after('estado');
            $tabla->boolean('requiere_revision_manual')->default(false);
            $tabla->string('mime_archivo_original', 100)->nullable()->after('ruta_archivo_original');
            $tabla->unsignedInteger('duracion_ocr_ms')->nullable()->after('texto_original_ocr'); // evidencia de RNF.02
            $tabla->json('lineas_sin_coincidencia')->nullable(); // líneas que la IA no pudo asociar a un producto
            $tabla->text('motivo_rechazo')->nullable()->after('aprobado_en');
            $tabla->foreignId('rechazado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabla->timestamp('rechazado_en')->nullable();
        });

        Schema::table('detalles_pedido', function (Blueprint $tabla) {
            $tabla->string('texto_original', 255)->nullable()->after('cantidad_rechazada'); // texto original que leyó la IA
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('order_items', function (Blueprint $tabla) {
                $tabla->dropColumn('raw_text');
            });

            Schema::table('orders', function (Blueprint $tabla) {
                $tabla->dropConstrainedForeignId('created_by');
                $tabla->dropConstrainedForeignId('rejected_by');
                $tabla->dropUnique(['source_message_id']);
                $tabla->dropColumn([
                    'source_message_id',
                    'notes',
                    'needs_manual_review',
                    'raw_file_mime',
                    'ocr_duration_ms',
                    'unmatched_lines',
                    'rejection_reason',
                    'rejected_at',
                ]);
            });
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000017_add_capture_fields_to_orders_table')->delete();

            return;
        }

        Schema::table('detalles_pedido', function (Blueprint $tabla) {
            $tabla->dropColumn('texto_original');
        });

        Schema::table('pedidos', function (Blueprint $tabla) {
            $tabla->dropConstrainedForeignId('creado_por');
            $tabla->dropConstrainedForeignId('rechazado_por');
            $tabla->dropUnique(['mensaje_origen_id']);
            $tabla->dropColumn([
                'mensaje_origen_id',
                'notas',
                'requiere_revision_manual',
                'mime_archivo_original',
                'duracion_ocr_ms',
                'lineas_sin_coincidencia',
                'motivo_rechazo',
                'rechazado_en',
            ]);
        });
    }
};