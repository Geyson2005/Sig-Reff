<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ESTADOS = [
        'pending_review' => 'pendiente_revision',
        'approved' => 'aprobado',
        'rejected' => 'rechazado',
        'in_route' => 'en_ruta',
        'partially_delivered' => 'entrega_parcial',
        'delivered' => 'entregado',
        'cancelled' => 'cancelado',
        'registered' => 'registrado',
        'available' => 'disponible',
        'maintenance' => 'mantenimiento',
        'planned' => 'planificada',
        'in_progress' => 'en_curso',
        'completed' => 'completada',
        'pending' => 'pendiente',
        'rescheduled' => 'reprogramado',
    ];

    private const ACCIONES = [
        'delivery_registered' => 'entrega_registrada',
        'import_registered' => 'importacion_registrada',
        'order_approved' => 'pedido_aprobado',
        'order_assigned' => 'pedido_asignado',
        'order_captured' => 'pedido_capturado',
        'order_created' => 'pedido_creado',
        'order_rejected' => 'pedido_rechazado',
        'order_unassigned' => 'pedido_desasignado',
        'order_updated' => 'pedido_actualizado',
        'product_created' => 'producto_creado',
        'route_cancelled' => 'ruta_cancelada',
        'route_created' => 'ruta_creada',
        'route_updated' => 'ruta_actualizada',
        'stock_adjustment' => 'ajuste_existencias',
    ];

    private const MODELOS = [
        'User' => 'Usuario',
        'Client' => 'Cliente',
        'Category' => 'Categoria',
        'Unit' => 'Unidad',
        'Product' => 'Producto',
        'AuditLog' => 'RegistroAuditoria',
        'Supplier' => 'Proveedor',
        'Import' => 'Importacion',
        'ImportItem' => 'DetalleImportacion',
        'Order' => 'Pedido',
        'OrderItem' => 'DetallePedido',
        'Truck' => 'Camion',
        'Route' => 'Ruta',
        'RouteOrder' => 'PedidoRuta',
        'DeliveryProof' => 'ComprobanteEntrega',
        'Backorder' => 'PedidoPendiente',
    ];

    private const TABLAS = [
        'users' => 'usuarios',
        'clients' => 'clientes',
        'categories' => 'categorias',
        'units' => 'unidades',
        'products' => 'productos',
        'audit_logs' => 'registros_auditoria',
        'suppliers' => 'proveedores',
        'imports' => 'importaciones',
        'import_items' => 'detalles_importacion',
        'orders' => 'pedidos',
        'order_items' => 'detalles_pedido',
        'trucks' => 'camiones',
        'routes' => 'rutas',
        'route_orders' => 'pedidos_ruta',
        'delivery_proofs' => 'comprobantes_entrega',
        'backorders' => 'pedidos_pendientes',
    ];

    private const COLUMNAS = [
        'users' => [
            'name' => 'nombre',
            'role' => 'rol',
            'phone' => 'telefono',
            'is_active' => 'esta_activo',
        ],
        'clients' => [
            'business_name' => 'razon_social',
            'address' => 'direccion',
            'latitude' => 'latitud',
            'longitude' => 'longitud',
            'phone' => 'telefono',
            'whatsapp_number' => 'numero_whatsapp',
            'is_active' => 'esta_activo',
        ],
        'categories' => [
            'name' => 'nombre',
            'description' => 'descripcion',
            'is_active' => 'esta_activo',
        ],
        'units' => [
            'name' => 'nombre',
            'abbreviation' => 'abreviatura',
        ],
        'products' => [
            'name' => 'nombre',
            'category_id' => 'categoria_id',
            'unit_id' => 'unidad_id',
            'unit_weight_kg' => 'peso_unitario_kg',
            'unit_volume_m3' => 'volumen_unitario_m3',
            'description' => 'descripcion',
            'current_stock' => 'existencias_actuales',
            'committed_stock' => 'existencias_comprometidas',
            'min_stock' => 'existencias_minimas',
            'is_active' => 'esta_activo',
        ],
        'audit_logs' => [
            'user_id' => 'usuario_id',
            'action' => 'accion',
            'model_type' => 'tipo_modelo',
            'model_id' => 'modelo_id',
            'product_id' => 'producto_id',
            'field_changed' => 'campo_modificado',
            'old_value' => 'valor_anterior',
            'new_value' => 'valor_nuevo',
            'ip_address' => 'direccion_ip',
            'user_agent' => 'agente_usuario',
        ],
        'suppliers' => [
            'business_name' => 'razon_social',
            'contact_name' => 'nombre_contacto',
            'phone' => 'telefono',
            'address' => 'direccion',
            'is_active' => 'esta_activo',
        ],
        'imports' => [
            'code' => 'codigo',
            'user_id' => 'usuario_id',
            'supplier_id' => 'proveedor_id',
            'import_date' => 'fecha_importacion',
            'status' => 'estado',
            'notes' => 'notas',
        ],
        'import_items' => [
            'import_id' => 'importacion_id',
            'product_id' => 'producto_id',
            'quantity' => 'cantidad',
        ],
        'orders' => [
            'code' => 'codigo',
            'client_id' => 'cliente_id',
            'source' => 'origen',
            'status' => 'estado',
            'raw_file_path' => 'ruta_archivo_original',
            'ocr_raw_text' => 'texto_original_ocr',
            'approved_by' => 'aprobado_por',
            'approved_at' => 'aprobado_en',
            'delivery_latitude' => 'latitud_entrega',
            'delivery_longitude' => 'longitud_entrega',
            'created_by' => 'creado_por',
            'source_message_id' => 'mensaje_origen_id',
            'notes' => 'notas',
            'needs_manual_review' => 'requiere_revision_manual',
            'raw_file_mime' => 'mime_archivo_original',
            'ocr_duration_ms' => 'duracion_ocr_ms',
            'unmatched_lines' => 'lineas_sin_coincidencia',
            'rejection_reason' => 'motivo_rechazo',
            'rejected_by' => 'rechazado_por',
            'rejected_at' => 'rechazado_en',
        ],
        'order_items' => [
            'order_id' => 'pedido_id',
            'product_id' => 'producto_id',
            'quantity_requested' => 'cantidad_solicitada',
            'quantity_committed' => 'cantidad_comprometida',
            'quantity_delivered' => 'cantidad_entregada',
            'quantity_rejected' => 'cantidad_rechazada',
            'raw_text' => 'texto_original',
        ],
        'trucks' => [
            'plate' => 'placa',
            'brand' => 'marca',
            'default_driver_id' => 'chofer_predeterminado_id',
            'max_weight_kg' => 'peso_maximo_kg',
            'max_volume_m3' => 'volumen_maximo_m3',
            'status' => 'estado',
        ],
        'routes' => [
            'code' => 'codigo',
            'truck_id' => 'camion_id',
            'driver_id' => 'chofer_id',
            'route_date' => 'fecha_ruta',
            'status' => 'estado',
            'current_weight_kg' => 'peso_actual_kg',
            'current_volume_m3' => 'volumen_actual_m3',
            'started_at' => 'iniciado_en',
            'completed_at' => 'completado_en',
        ],
        'route_orders' => [
            'route_id' => 'ruta_id',
            'order_id' => 'pedido_id',
            'sequence_order' => 'orden_secuencia',
            'delivery_status' => 'estado_entrega',
            'delivered_at' => 'entregado_en',
        ],
        'delivery_proofs' => [
            'order_id' => 'pedido_id',
            'route_id' => 'ruta_id',
            'photo_path' => 'ruta_foto',
            'delivered_at' => 'entregado_en',
            'gps_latitude' => 'latitud_gps',
            'gps_longitude' => 'longitud_gps',
            'notes' => 'notas',
            'has_partial_rejection' => 'tiene_rechazo_parcial',
            'client_uuid' => 'uuid_cliente',
            'captured_at' => 'capturado_en',
            'gps_accuracy_m' => 'precision_gps_m',
            'rejection_reason' => 'motivo_rechazo',
        ],
        'backorders' => [
            'order_item_id' => 'detalle_pedido_id',
            'product_id' => 'producto_id',
            'client_id' => 'cliente_id',
            'quantity_pending' => 'cantidad_pendiente',
            'status' => 'estado',
            'rescheduled_order_id' => 'pedido_reprogramado_id',
        ],
    ];

    private const MIGRACIONES = [
        '0001_01_01_000000_create_users_table' => '0001_01_01_000000_crear_usuarios_tabla',
        '2024_01_01_000002_create_clients_table' => '2024_01_01_000002_crear_clientes_tabla',
        '2024_01_01_000003_create_categories_table' => '2024_01_01_000003_crear_categorias_tabla',
        '2024_01_01_000004_create_units_table' => '2024_01_01_000004_crear_unidades_tabla',
        '2024_01_01_000005_create_products_table' => '2024_01_01_000005_crear_productos_tabla',
        '2024_01_01_000006_create_audit_logs_table' => '2024_01_01_000006_crear_registros_auditoria_tabla',
        '2024_01_01_000007_create_suppliers_table' => '2024_01_01_000007_crear_proveedores_tabla',
        '2024_01_01_000008_create_imports_table' => '2024_01_01_000008_crear_importaciones_tabla',
        '2024_01_01_000009_create_import_items_table' => '2024_01_01_000009_crear_detalles_importacion_tabla',
        '2024_01_01_000010_create_orders_table' => '2024_01_01_000010_crear_pedidos_tabla',
        '2024_01_01_000010_create_orders_table_items' => '2024_01_01_000010_crear_pedidos_tabla_detalles',
        '2024_01_01_000012_create_trucks_table' => '2024_01_01_000012_crear_camiones_tabla',
        '2024_01_01_000013_create_routes_table' => '2024_01_01_000013_crear_rutas_tabla',
        '2024_01_01_000014_create_route_orders_table' => '2024_01_01_000014_crear_pedidos_ruta_tabla',
        '2024_01_01_000015_create_delivery_proofs_table' => '2024_01_01_000015_crear_comprobantes_entrega_tabla',
        '2024_01_01_000016_create_backorders_table' => '2024_01_01_000016_crear_pedidos_pendientes_tabla',
        '2024_01_01_000017_add_capture_fields_to_orders_table' => '2024_01_01_000017_agregar_campos_captura_a_pedidos_tabla',
        '2024_01_01_000018_add_delivery_tracking_fields' => '2024_01_01_000018_agregar_campos_seguimiento_entrega',
    ];

    public function up(): void
    {
        $this->traducir(false);
    }

    public function down(): void
    {
        $this->traducir(true);
    }

    private function traducir(bool $revertir): void
    {
        if ($revertir) {
            $this->traducirValores(true);
        }

        $tablas = $revertir ? array_flip(self::TABLAS) : self::TABLAS;

        foreach ($tablas as $anterior => $nueva) {
            if (Schema::hasTable($anterior) && Schema::hasTable($nueva)) {
                throw new RuntimeException("Existen las tablas {$anterior} y {$nueva}; no se pueden combinar automaticamente.");
            }
        }

        foreach ($tablas as $anterior => $nueva) {
            if (! Schema::hasTable($anterior)) {
                continue;
            }

            $tablaOriginal = $revertir ? $nueva : $anterior;
            $columnas = self::COLUMNAS[$tablaOriginal] ?? [];
            $columnas = $revertir ? array_flip($columnas) : $columnas;
            $existentes = Schema::getColumnListing($anterior);

            foreach ($columnas as $columnaAnterior => $columnaNueva) {
                if (in_array($columnaAnterior, $existentes, true)) {
                    if (in_array($columnaNueva, $existentes, true)) {
                        throw new RuntimeException("Existen ambas columnas {$columnaAnterior} y {$columnaNueva} en {$anterior}.");
                    }

                    $this->renombrarColumna($anterior, $columnaAnterior, $columnaNueva);
                }
            }

            Schema::rename($anterior, $nueva);
        }

        if (! $revertir) {
            $this->traducirValores(false);
        }

        $historial = config('database.migrations.table', 'migrations');
        $migraciones = $revertir ? array_flip(self::MIGRACIONES) : self::MIGRACIONES;

        foreach ($migraciones as $anterior => $nueva) {
            if (! DB::table($historial)->where('migration', $nueva)->exists()) {
                DB::table($historial)->where('migration', $anterior)->update(['migration' => $nueva]);
            }
        }
    }

    private function renombrarColumna(string $nombreTabla, string $anterior, string $nueva): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $gramatica = DB::connection()->getQueryGrammar();
            $tabla = $gramatica->wrapTable($nombreTabla);
            $columnaAnterior = $gramatica->wrap($anterior);
            $columnaNueva = $gramatica->wrap($nueva);
            $estructura = (array) DB::selectOne('SHOW CREATE TABLE '.$tabla);

            if (! preg_match('/^\s*'.preg_quote($columnaAnterior, '/').'\s+(.+?),?$/m', $estructura['Create Table'], $coincidencia)) {
                throw new RuntimeException("No se pudo leer la definicion de {$nombreTabla}.{$anterior}.");
            }

            $definicion = str_replace($columnaAnterior, $columnaNueva, rtrim($coincidencia[1], ','));
            DB::statement("ALTER TABLE {$tabla} CHANGE COLUMN {$columnaAnterior} {$columnaNueva} {$definicion}");

            return;
        }

        Schema::table($nombreTabla, function (Blueprint $tabla) use ($anterior, $nueva) {
            $tabla->renameColumn($anterior, $nueva);
        });
    }

    private function traducirValores(bool $revertir): void
    {
        $estados = $revertir ? array_flip(self::ESTADOS) : self::ESTADOS;

        foreach (['importaciones', 'pedidos', 'camiones', 'rutas', 'pedidos_ruta', 'pedidos_pendientes'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            $columna = $tabla === 'pedidos_ruta' ? 'estado_entrega' : 'estado';

            if (! Schema::hasColumn($tabla, $columna)) {
                continue;
            }

            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $gramatica = DB::connection()->getQueryGrammar();
                $nombreTabla = $gramatica->wrapTable($tabla);
                $nombreColumna = $gramatica->wrap($columna);
                $estructura = (array) DB::selectOne('SHOW CREATE TABLE '.$nombreTabla);
                preg_match('/^\s*'.preg_quote($nombreColumna, '/').'\s+(.+?),?$/m', $estructura['Create Table'], $coincidencia);
                $definicion = rtrim($coincidencia[1], ',');

                if (preg_match('/^enum\((.*?)\)/i', $definicion, $enumeracion)) {
                    preg_match_all("/'([^']*)'/", $enumeracion[1], $valores);
                    $actuales = $valores[1];
                    $nuevos = array_map(fn (string $valor): string => $estados[$valor] ?? $valor, $actuales);

                    if ($actuales === $nuevos) {
                        continue;
                    }

                    $ampliados = array_unique(array_merge($actuales, $nuevos));
                    $lista = implode(',', array_map(fn (string $valor): string => DB::connection()->getPdo()->quote($valor), $ampliados));
                    $ampliada = preg_replace('/^enum\(.*?\)/i', 'enum('.$lista.')', $definicion, 1);
                    DB::statement("ALTER TABLE {$nombreTabla} MODIFY COLUMN {$nombreColumna} {$ampliada}");

                    foreach ($estados as $anterior => $nuevo) {
                        DB::table($tabla)->where($columna, $anterior)->update([$columna => $nuevo]);
                    }

                    $literales = [];

                    foreach ($estados as $anterior => $nuevo) {
                        $literales["'".$anterior."'"] = "'".$nuevo."'";
                    }

                    $definicion = strtr($definicion, $literales);
                    DB::statement("ALTER TABLE {$nombreTabla} MODIFY COLUMN {$nombreColumna} {$definicion}");

                    continue;
                }
            }

            foreach ($estados as $anterior => $nuevo) {
                DB::table($tabla)->where($columna, $anterior)->update([$columna => $nuevo]);
            }
        }

        if (Schema::hasTable('registros_auditoria')) {
            $campos = array_merge(...array_values(self::COLUMNAS));
            $campos['truck'] = 'camion';

            foreach (['accion' => self::ACCIONES, 'tipo_modelo' => self::MODELOS, 'campo_modificado' => $campos] as $columna => $valores) {
                foreach ($revertir ? array_flip($valores) : $valores as $anterior => $nuevo) {
                    DB::table('registros_auditoria')->where($columna, $anterior)->update([$columna => $nuevo]);
                }
            }
        }

        if (Schema::hasTable('pedidos') && Schema::hasColumn('pedidos', 'lineas_sin_coincidencia')) {
            $claves = ['quantity' => 'cantidad', 'product_id' => 'producto_id', 'raw_text' => 'texto_original'];
            $claves = $revertir ? array_flip($claves) : $claves;
            DB::table('pedidos')->whereNotNull('lineas_sin_coincidencia')
                ->select(['id', 'lineas_sin_coincidencia'])
                ->chunkById(100, function ($pedidos) use ($claves) {
                    foreach ($pedidos as $pedido) {
                        $lineas = json_decode($pedido->lineas_sin_coincidencia, true);

                        if (! is_array($lineas)) {
                            continue;
                        }

                        foreach ($lineas as &$linea) {
                            if (! is_array($linea)) {
                                continue;
                            }

                            foreach ($claves as $anterior => $nueva) {
                                if (array_key_exists($anterior, $linea) && ! array_key_exists($nueva, $linea)) {
                                    $linea[$nueva] = $linea[$anterior];
                                    unset($linea[$anterior]);
                                }
                            }
                        }
                        unset($linea);

                        DB::table('pedidos')->where('id', $pedido->id)->update([
                            'lineas_sin_coincidencia' => json_encode($lineas, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        ]);
                    }
                });
        }
    }
};
