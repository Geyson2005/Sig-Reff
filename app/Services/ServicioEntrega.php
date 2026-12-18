<?php

namespace App\Services;

use App\Exceptions\ExcepcionEntrega;
use App\Models\ComprobanteEntrega;
use App\Models\Pedido;
use App\Models\DetallePedido;
use App\Models\Producto;
use App\Models\Ruta as RutaEntrega;
use App\Models\PedidoRuta;
use App\Models\Camion;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ServicioEntrega
{
    //motivos de rechazo que el chofer puede elegir
    public const MOTIVOS = [
        'producto_danado' => 'Producto en mal estado',
        'cliente_recibe_menos' => 'El cliente recibe menos de lo pedido',
        'pedido_incorrecto' => 'Error en el pedido',
        'no_recibido' => 'El cliente no recibió la mercadería',
        'otro' => 'Otro motivo',
    ];

    private const EXTENSIONES_FOTO = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

  
    public function registrar(Usuario $chofer, array $datos, UploadedFile $foto): array
    {
        $uuid = (string) $datos['uuid'];

        $existente = ComprobanteEntrega::query()->where('uuid_cliente', $uuid)->first();

        if ($existente !== null) {
            return $this->duplicado($existente, $chofer);
        }

        $extension = $this->extensionFoto($foto);
        $rutaGuardada = null;

        try {
            return DB::transaction(function () use ($chofer, $datos, $foto, $uuid, $extension, &$rutaGuardada) {
                $vinculo = PedidoRuta::query()->find((int) $datos['pedido_ruta_id']);

                if ($vinculo === null) {
                    throw new ExcepcionEntrega('La parada no existe.', 404);
                }

                
                $ruta = RutaEntrega::query()->whereKey($vinculo->ruta_id)->lockForUpdate()->firstOrFail();

                $repetido = ComprobanteEntrega::query()->where('uuid_cliente', $uuid)->lockForUpdate()->first();

                if ($repetido !== null) {
                    return $this->duplicado($repetido, $chofer);
                }

                if ((int) $ruta->chofer_id !== (int) $chofer->id) {
                    throw new ExcepcionEntrega('Esta parada no pertenece a tu ruta.', 403);
                }

                if (! in_array($ruta->estado, ['planificada', 'en_curso'], true)) {
                    throw new ExcepcionEntrega("La ruta {$ruta->codigo} ya no está activa (estado: {$ruta->etiqueta_estado}).", 409);
                }

                $pedidoRuta = PedidoRuta::query()->whereKey($vinculo->id)->lockForUpdate()->first();

                if ($pedidoRuta === null) {
                    throw new ExcepcionEntrega('Esta parada ya no pertenece a la ruta.', 409);
                }

                if ($pedidoRuta->estado_entrega !== 'pendiente') {
                    throw new ExcepcionEntrega('Esta parada ya fue registrada.', 409);
                }

                $pedido = Pedido::query()->whereKey($pedidoRuta->pedido_id)->lockForUpdate()->with('detalles.producto')->firstOrFail();

                if ($pedido->estado !== 'en_ruta') {
                    throw new ExcepcionEntrega("El pedido {$pedido->codigo} no está en ruta (estado actual: {$pedido->etiqueta_estado}).", 409);
                }

                $detalles = $pedido->detalles->filter(fn (DetallePedido $detalle) => $detalle->cantidad_comprometida > 0)->keyBy('id');

                if ($detalles->isEmpty()) {
                    throw new ExcepcionEntrega("El pedido {$pedido->codigo} no tiene productos comprometidos.", 409);
                }

                $entregados = [];

                foreach ((array) $datos['lineas'] as $linea) {
                    $detalleId = (int) ($linea['detalle_id'] ?? 0);

                    if (! $detalles->has($detalleId)) {
                        throw new ExcepcionEntrega('Una de las líneas no pertenece a este pedido.', 422);
                    }

                    if (array_key_exists($detalleId, $entregados)) {
                        throw new ExcepcionEntrega('Una línea del pedido está repetida.', 422);
                    }

                    $cantidad = (int) ($linea['entregado'] ?? -1);
                    $detalle = $detalles[$detalleId];

                    if ($cantidad < 0 || $cantidad > $detalle->cantidad_comprometida) {
                        throw new ExcepcionEntrega(sprintf(
                            'No puedes entregar más de lo comprometido (%d) en «%s».',
                            $detalle->cantidad_comprometida,
                            $detalle->producto->nombre ?? 'producto'
                        ), 422);
                    }

                    $entregados[$detalleId] = $cantidad;
                }

                if (count($entregados) !== $detalles->count()) {
                    throw new ExcepcionEntrega('Faltan líneas del pedido en el registro de la entrega.', 422);
                }

                $totalComprometido = (int) $detalles->sum('cantidad_comprometida');
                $totalEntregado = array_sum($entregados);
                $totalRechazado = $totalComprometido - $totalEntregado;

                $codigoMotivo = $datos['motivo'] ?? null;
                $notas = isset($datos['notas']) && trim((string) $datos['notas']) !== '' ? trim((string) $datos['notas']) : null;

                if ($totalRechazado > 0) {
                    if ($codigoMotivo === null || ! isset(self::MOTIVOS[$codigoMotivo])) {
                        throw new ExcepcionEntrega('Indica el motivo del rechazo parcial.', 422);
                    }

                    if ($codigoMotivo === 'otro' && $notas === null) {
                        throw new ExcepcionEntrega('Describe el motivo en las notas.', 422);
                    }
                } else {
                    $codigoMotivo = null;
                }

                // --- Fecha y hora: las del teléfono, sin permitir fechas futuras ni anteriores a la víspera de la ruta ---
                $zonaHoraria = (string) config('app.timezone');
                $entregadoEn = Carbon::parse((string) $datos['entregado_en'])->setTimezone($zonaHoraria);
                $fechaMinima = $ruta->fecha_ruta->copy()->startOfDay()->subDay();

                if ($entregadoEn->gt(now())) {
                    $entregadoEn = now();
                }

                if ($entregadoEn->lt($fechaMinima)) {
                    $entregadoEn = $fechaMinima;
                }

                $capturadoEn = ! empty($datos['capturado_en'])
                    ? Carbon::parse((string) $datos['capturado_en'])->setTimezone($zonaHoraria)
                    : null;

                // --- Stock: lo comprometido sale del almacén; lo rechazado se reingresa en el Sprint 7 ---
                $porProducto = [];

                foreach ($detalles as $detalle) {
                    $porProducto[$detalle->producto_id] = ($porProducto[$detalle->producto_id] ?? 0) + $detalle->cantidad_comprometida;
                }

                ksort($porProducto);

                $productos = Producto::query()
                    ->whereIn('id', array_keys($porProducto))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($porProducto as $productoId => $cantidad) {
                    $producto = $productos->get($productoId);

                    if ($producto === null || $producto->existencias_comprometidas < $cantidad || $producto->existencias_actuales < $cantidad) {
                        throw new ExcepcionEntrega(sprintf(
                            'El stock de «%s» no coincide con lo comprometido. Avisa al Encargado.',
                            $producto->nombre ?? 'producto'
                        ), 409);
                    }
                }

                // Foto de la guía: se guarda recién aquí, con todo validado.
                $rutaGuardada = $foto->storeAs('deliveries/' . now()->format('Y/m'), $uuid . '.' . $extension, 'local');

                if ($rutaGuardada === false) {
                    throw new ExcepcionEntrega('No se pudo guardar la foto. Inténtalo de nuevo.', 500);
                }

                foreach ($porProducto as $productoId => $cantidad) {
                    $producto = $productos[$productoId];

                    // save() dispara el ObservadorProducto: queda auditado cada cambio de stock (RF.02).
                    $producto->existencias_comprometidas -= $cantidad;
                    $producto->existencias_actuales -= $cantidad;
                    $producto->save();
                }

                foreach ($detalles as $detalleId => $detalle) {
                    $detalle->update([
                        'cantidad_entregada' => $entregados[$detalleId],
                        'cantidad_rechazada' => $detalle->cantidad_comprometida - $entregados[$detalleId],
                    ]);
                    if ($detalle->cantidad_rechazada > 0) {
                        app(ServicioPedidoPendiente::class)->crearPorRechazo($detalle, $pedido->cliente_id);
                    }
                }

                if ($totalRechazado === 0) {
                    $estadoEntrega = 'entregado';
                    $estadoPedido = 'entregado';
                } elseif ($totalEntregado === 0) {
                    $estadoEntrega = 'rechazado';
                    $estadoPedido = 'entrega_parcial';
                } else {
                    $estadoEntrega = 'entrega_parcial';
                    $estadoPedido = 'entrega_parcial';
                }

                $pedidoRuta->update(['estado_entrega' => $estadoEntrega, 'entregado_en' => $entregadoEn]);
                $pedido->update(['estado' => $estadoPedido]);

                $comprobante = ComprobanteEntrega::create([
                    'pedido_id' => $pedido->id,
                    'ruta_id' => $ruta->id,
                    'chofer_id' => $chofer->id,
                    'uuid_cliente' => $uuid,
                    'ruta_foto' => $rutaGuardada,
                    'entregado_en' => $entregadoEn,
                    'capturado_en' => $capturadoEn,
                    'latitud_gps' => $datos['latitud_gps'] ?? null,
                    'longitud_gps' => $datos['longitud_gps'] ?? null,
                    'precision_gps_m' => $datos['precision_gps_m'] ?? null,
                    'notas' => $notas,
                    'motivo_rechazo' => $codigoMotivo !== null ? self::MOTIVOS[$codigoMotivo] : null,
                    'tiene_rechazo_parcial' => $totalRechazado > 0,
                ]);

                $this->avanzarRuta($ruta);

                ServicioRegistroAuditoria::registrar(
                    accion: 'entrega_registrada',
                    tipoModelo: 'Pedido',
                    modeloId: $pedido->id,
                    campoModificado: 'estado',
                    valorAnterior: 'en_ruta',
                    valorNuevo: $estadoPedido . ($totalRechazado > 0 ? " ({$totalRechazado} unidad(es) rechazadas)" : '')
                );

                return $this->resultado($comprobante, false);
            });
        } catch (Throwable $excepcion) {
            if ($rutaGuardada !== null) {
                Storage::disk('local')->delete($rutaGuardada);
            }

            throw $excepcion;
        }
    }

    private function avanzarRuta(RutaEntrega $ruta): void
    {
        $camion = Camion::query()->whereKey($ruta->camion_id)->lockForUpdate()->firstOrFail();

        $pendientes = PedidoRuta::query()
            ->where('ruta_id', $ruta->id)
            ->where('estado_entrega', 'pendiente')
            ->count();

        if ($ruta->estado === 'planificada') {
            $ruta->update(['estado' => 'en_curso', 'iniciado_en' => now()]);
        }

        if ($pendientes === 0) {
            $ruta->update(['estado' => 'completada', 'completado_en' => now()]);

            $otrasEnCurso = RutaEntrega::query()
                ->where('camion_id', $camion->id)
                ->where('estado', 'en_curso')
                ->where('id', '!=', $ruta->id)
                ->exists();

            if ($camion->estado === 'en_ruta' && ! $otrasEnCurso) {
                $camion->update(['estado' => 'disponible']);
            }

            return;
        }

        if ($camion->estado === 'disponible') {
            $camion->update(['estado' => 'en_ruta']);
        }
    }

    private function extensionFoto(UploadedFile $foto): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $foto->getRealPath());

        if (! is_string($mime) || ! isset(self::EXTENSIONES_FOTO[$mime])) {
            throw new ExcepcionEntrega('La foto debe ser una imagen JPG, PNG o WEBP.', 422);
        }

        return self::EXTENSIONES_FOTO[$mime];
    }

    private function duplicado(ComprobanteEntrega $comprobante, Usuario $chofer): array
    {
        if ((int) $comprobante->chofer_id !== (int) $chofer->id) {
            throw new ExcepcionEntrega('Este envío ya fue registrado por otro usuario.', 409);
        }

        return $this->resultado($comprobante, true);
    }

    private function resultado(ComprobanteEntrega $comprobante, bool $duplicado): array
    {
        $pedidoRuta = PedidoRuta::query()
            ->where('ruta_id', $comprobante->ruta_id)
            ->where('pedido_id', $comprobante->pedido_id)
            ->first();

        return [
            'duplicado' => $duplicado,
            'comprobante_id' => $comprobante->id,
            'pedido_id' => $comprobante->pedido_id,
            'estado_pedido' => Pedido::query()->whereKey($comprobante->pedido_id)->value('estado'),
            'estado_entrega' => $pedidoRuta?->estado_entrega,
            'estado_ruta' => RutaEntrega::query()->whereKey($comprobante->ruta_id)->value('estado'),
            'unidades_rechazadas' => (int) DetallePedido::query()->where('pedido_id', $comprobante->pedido_id)->sum('cantidad_rechazada'),
        ];
    }
}
