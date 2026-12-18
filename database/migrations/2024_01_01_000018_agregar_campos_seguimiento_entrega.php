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
        if (Schema::hasTable('delivery_proofs') || Schema::hasColumn('comprobantes_entrega', 'uuid_cliente')) {
            return;
        }

        Schema::table('comprobantes_entrega', function (Blueprint $tabla) {
            // Identificador generado en el celular: evita duplicados si un envío se reintenta (HU19).
            $tabla->uuid('uuid_cliente')->nullable()->unique()->after('chofer_id');
            $tabla->timestamp('capturado_en')->nullable()->after('entregado_en'); // hora del teléfono al fotografiar
            $tabla->decimal('precision_gps_m', 8, 1)->nullable()->after('longitud_gps');
            $tabla->string('motivo_rechazo', 255)->nullable()->after('notas');
        });

        Schema::table('pedidos_ruta', function (Blueprint $tabla) {
            $tabla->timestamp('entregado_en')->nullable()->after('estado_entrega');
        });

        Schema::table('rutas', function (Blueprint $tabla) {
            $tabla->timestamp('iniciado_en')->nullable()->after('estado');
            $tabla->timestamp('completado_en')->nullable()->after('iniciado_en');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('delivery_proofs')) {
            Schema::table('routes', function (Blueprint $tabla) {
                $tabla->dropColumn(['started_at', 'completed_at']);
            });

            Schema::table('route_orders', function (Blueprint $tabla) {
                $tabla->dropColumn('delivered_at');
            });

            Schema::table('delivery_proofs', function (Blueprint $tabla) {
                $tabla->dropUnique(['client_uuid']);
                $tabla->dropColumn(['client_uuid', 'captured_at', 'gps_accuracy_m', 'rejection_reason']);
            });
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000018_add_delivery_tracking_fields')->delete();

            return;
        }

        Schema::table('rutas', function (Blueprint $tabla) {
            $tabla->dropColumn(['iniciado_en', 'completado_en']);
        });

        Schema::table('pedidos_ruta', function (Blueprint $tabla) {
            $tabla->dropColumn('entregado_en');
        });

        Schema::table('comprobantes_entrega', function (Blueprint $tabla) {
            $tabla->dropUnique(['uuid_cliente']);
            $tabla->dropColumn(['uuid_cliente', 'capturado_en', 'precision_gps_m', 'motivo_rechazo']);
        });
    }
};