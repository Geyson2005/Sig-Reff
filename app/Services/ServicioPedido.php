<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServicioPedido
{
    public function crearManual(array $datos, Usuario $usuario): Pedido
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $pedido = Pedido::create([
                'cliente_id' => $datos['cliente_id'],
                'creado_por' => $usuario->id,
                'origen' => 'manual',
                'estado' => 'pendiente_revision',
                'notas' => $datos['notas'] ?? null,
            ]);

            $unidades = 0;

            foreach ($datos['detalles'] as $linea) {
                $cantidad = (int) $linea['cantidad'];

                $pedido->detalles()->create([
                    'producto_id' => (int) $linea['producto_id'],
                    'cantidad_solicitada' => $cantidad,
                ]);

                $unidades += $cantidad;
            }

            ServicioRegistroAuditoria::registrar(
                accion: 'pedido_creado',
                tipoModelo: 'Pedido',
                modeloId: $pedido->id,
                campoModificado: 'origen',
                valorNuevo: sprintf('%s: manual, %d producto(s), %d unidad(es)', $pedido->codigo, count($datos['detalles']), $unidades)
            );

            return $pedido;
        });
    }

    public function actualizarDetalles(Pedido $pedido, array $detalles): Pedido
    {
        return DB::transaction(function () use ($pedido, $detalles) {
            // Se relee el pedido con bloqueo: evita editarlo mientras otra persona lo aprueba.
            $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            $this->comprobarPendiente($pedido, 'modificar');

            $solicitado = collect($detalles)
                ->groupBy(fn (array $linea) => (int) $linea['producto_id'])
                ->map(fn ($lineas) => (int) $lineas->sum(fn (array $linea) => (int) $linea['cantidad']))
                ->sortKeys();

            $actual = $pedido->detalles()->get()->groupBy('producto_id');
            $antes = $actual->map(fn ($lineas) => (int) $lineas->sum('cantidad_solicitada'))->sortKeys();

            foreach ($actual as $productoId => $lineas) {
                $conservar = $lineas->first();
                $lineas->slice(1)->each(fn ($duplicado) => $duplicado->delete());

                if (! $solicitado->has($productoId)) {
                    $conservar->delete();
                } elseif ($conservar->cantidad_solicitada !== $solicitado[$productoId]) {
                    $conservar->update(['cantidad_solicitada' => $solicitado[$productoId]]);
                }
            }

            foreach ($solicitado as $productoId => $cantidad) {
                if (! $actual->has($productoId)) {
                    $pedido->detalles()->create([
                        'producto_id' => $productoId,
                        'cantidad_solicitada' => $cantidad,
                    ]);
                }
            }

            $ids = $antes->keys()->merge($solicitado->keys())->unique()->values()->all();
            $skus = Producto::query()->whereIn('id', $ids)->pluck('sku', 'id');

            $descripcion = fn (Collection $cantidades): string => $cantidades
                ->map(fn (int $cantidad, $productoId) => ($skus[$productoId] ?? '#' . $productoId) . ' x' . $cantidad)
                ->implode('; ');

            $anterior = $descripcion($antes);
            $actualizado = $descripcion($solicitado);

            if ($anterior !== $actualizado) {
                ServicioRegistroAuditoria::registrar(
                    accion: 'pedido_actualizado',
                    tipoModelo: 'Pedido',
                    modeloId: $pedido->id,
                    campoModificado: 'detalles',
                    valorAnterior: Str::limit($anterior, 250, '…'),
                    valorNuevo: Str::limit($actualizado, 250, '…')
                );
            }

            return $pedido;
        });
    }

    public function rechazar(Pedido $pedido, Usuario $usuario, string $motivo): Pedido
    {
        return DB::transaction(function () use ($pedido, $usuario, $motivo) {
            $pedido = Pedido::query()->whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            $this->comprobarPendiente($pedido, 'rechazar');

            $pedido->update([
                'estado' => 'rechazado',
                'motivo_rechazo' => trim($motivo),
                'rechazado_por' => $usuario->id,
                'rechazado_en' => now(),
            ]);

            ServicioRegistroAuditoria::registrar(
                accion: 'pedido_rechazado',
                tipoModelo: 'Pedido',
                modeloId: $pedido->id,
                campoModificado: 'estado',
                valorAnterior: 'pendiente_revision',
                valorNuevo: 'rechazado'
            );

            return $pedido;
        });
    }

    private function comprobarPendiente(Pedido $pedido, string $accionHttp): void
    {
        if ($pedido->estado !== 'pendiente_revision') {
            throw new DomainException(
                "El pedido {$pedido->codigo} ya no está pendiente de revisión "
                . "(estado actual: {$pedido->etiqueta_estado}); no se puede {$accionHttp}."
            );
        }
    }
}