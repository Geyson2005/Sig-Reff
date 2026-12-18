<?php

namespace App\Services;

use App\Exceptions\ExcepcionExistenciasInsuficientes;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

class ServicioAprobacionPedido
{
    public function aprobar(Pedido $pedido, Usuario $aprobador): Pedido
    {
        return DB::transaction(function () use ($pedido, $aprobador) {
            
            $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($pedido->estado !== 'pendiente_revision') {
                throw new DomainException(
                    "El pedido {$pedido->codigo} no está pendiente de revisión (estado actual: {$pedido->estado})."
                );
            }

            $detalles = $pedido->detalles()->get();

            if ($detalles->isEmpty()) {
                throw new DomainException("El pedido {$pedido->codigo} no tiene productos.");
            }

            $obligatorio = $detalles
                ->groupBy('producto_id')
                ->map(fn ($lineas) => (int) $lineas->sum('cantidad_solicitada'));

            $productos = Producto::query()
                ->whereIn('id', $obligatorio->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $faltantes = [];

            foreach ($obligatorio as $productoId => $cantidad) {
                $producto = $productos[$productoId];
                $disponible = $producto->existencias_actuales - $producto->existencias_comprometidas;

                if ($cantidad > $disponible) {
                    $faltantes[] = [
                        'producto_id' => $producto->id,
                        'nombre' => $producto->nombre,
                        'sku' => $producto->sku,
                        'solicitado' => $cantidad,
                        'disponible' => max(0, $disponible),
                    ];
                }
            }

            if ($faltantes !== []) {
                throw new ExcepcionExistenciasInsuficientes($faltantes, $pedido->codigo);
            }

            foreach ($obligatorio as $productoId => $cantidad) {
                $producto = $productos[$productoId];

                
                $producto->existencias_comprometidas += $cantidad;
                $producto->save();
            }

            foreach ($detalles as $detalle) {
                $detalle->update(['cantidad_comprometida' => $detalle->cantidad_solicitada]);
            }

            $pedido->update([
                'estado' => 'aprobado',
                'aprobado_por' => $aprobador->id,
                'aprobado_en' => now(),
            ]);

            ServicioRegistroAuditoria::registrar(
                accion: 'pedido_aprobado',
                tipoModelo: 'Pedido',
                modeloId: $pedido->id,
                campoModificado: 'estado',
                valorAnterior: 'pendiente_revision',
                valorNuevo: 'aprobado'
            );

            return $pedido;
        });
    }
}