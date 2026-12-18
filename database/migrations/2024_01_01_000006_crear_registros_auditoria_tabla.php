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
        if (Schema::hasTable('audit_logs') || Schema::hasTable('registros_auditoria')) {
            return;
        }

        Schema::create('registros_auditoria', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabla->string('accion', 100);
            $tabla->string('tipo_modelo', 100);
            $tabla->unsignedBigInteger('modelo_id');
            $tabla->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $tabla->string('campo_modificado', 100)->nullable();
            $tabla->string('valor_anterior', 255)->nullable();
            $tabla->string('valor_nuevo', 255)->nullable();
            $tabla->string('direccion_ip', 45)->nullable();
            $tabla->string('agente_usuario', 255)->nullable();
            $tabla->timestamps();

            $tabla->index(['tipo_modelo', 'modelo_id']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::dropIfExists('audit_logs');
            \Illuminate\Support\Facades\DB::table(config('database.migrations.table', 'migrations'))
                ->where('migration', '2024_01_01_000006_create_audit_logs_table')->delete();

            return;
        }

        Schema::dropIfExists('registros_auditoria');
    }
};