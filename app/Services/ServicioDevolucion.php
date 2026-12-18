<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\Producto;
use App\Models\Usuario;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ServicioDevolucion
{
    public const FILTROS = ['pendiente' => 'Por reingresar', 'reingresada' => 'Reingresadas', 'todas' => 'Todas'];

    private function consulta(): Builder
    {
        return DetallePedido::query()->where('cantidad_rechazada', '>', 0);
    }

    public function resumenPendiente(): array
    {
        $consulta = $this->consulta()->whereNull('reingresado_en');
        $antigua = (clone $consulta)->min('updated_at');

        return [
            'lineas' => (clone $consulta)->count(),
            'unidades' => (int) (clone $consulta)->sum('cantidad_rechazada'),
            'dias_antiguedad' => $antigua ? (int) abs(Carbon::parse($antigua)->diffInDays(now())) : null,
        ];
    }

    public function paginar(string $estado, string $busqueda, int $porPagina = 15): LengthAwarePaginator
    {
        $estado = array_key_exists($estado, self::FILTROS) ? $estado : 'pendiente';
        $consulta = $this->consulta()->with(['pedido.cliente', 'pedido.comprobantesEntrega.chofer', 'producto.unidad', 'responsableReingreso']);
        if ($estado === 'pendiente') {
            $consulta->whereNull('reingresado_en');
        } elseif ($estado === 'reingresada') {
            $consulta->whereNotNull('reingresado_en');
        }
        if ($busqueda !== '') {
            $patron = '%'.addcslashes($busqueda, '%_\\').'%';
            $consulta->where(function (Builder $consulta) use ($patron) {
                $consulta->whereHas('pedido', fn (Builder $pedido) => $pedido->where('codigo', 'like', $patron))
                    ->orWhereHas('pedido.cliente', fn (Builder $cliente) => $cliente->where('razon_social', 'like', $patron))
                    ->orWhereHas('producto', fn (Builder $producto) => $producto->where('nombre', 'like', $patron)->orWhere('sku', 'like', $patron));
            });
        }

        if ($estado === 'reingresada') {
            $consulta->orderByDesc('reingresado_en');
        } else {
            $consulta->orderByRaw('(reingresado_en IS NULL) DESC')->orderBy('updated_at');
        }

        return $consulta->orderBy('id')->paginate($porPagina)->withQueryString()->through(function (DetallePedido $detalle) {
            $comprobante = $detalle->pedido->comprobantesEntrega->sortByDesc('id')->first();

            return [
                'detalle' => $detalle,
                'comprobante' => $comprobante,
                'entregado_en' => $comprobante?->entregado_en?->format('d/m/Y H:i'),
                'motivo' => $comprobante?->motivo_rechazo,
                'chofer' => $comprobante?->chofer?->nombre,
            ];
        });
    }

    public function confirmarReingreso(int $detalleId, int $recibidas, ?string $nota, Usuario $usuario): DetallePedido
    {
        return DB::transaction(function () use ($detalleId, $recibidas, $nota, $usuario) {
            $detalle = DetallePedido::query()->whereKey($detalleId)->lockForUpdate()->first();
            if ($detalle === null || $detalle->cantidad_rechazada <= 0) {
                throw new DomainException('Esta línea no tiene unidades devueltas.');
            }
            if ($detalle->reingresado_en !== null) {
                throw new DomainException('Esta devolución ya tiene un reingreso confirmado.');
            }
            if ($recibidas < 0 || $recibidas > $detalle->cantidad_rechazada) {
                throw new DomainException('La cantidad debe estar entre cero y las unidades devueltas.');
            }
            $nota = trim($nota ?? '');
            if ($recibidas < $detalle->cantidad_rechazada && $nota === '') {
                throw new DomainException('Indica una observación cuando ingresan menos unidades de las devueltas.');
            }
            if ($recibidas > 0) {
                $producto = Producto::query()->whereKey($detalle->producto_id)->lockForUpdate()->firstOrFail();
                if ($producto->existencias_actuales + $recibidas > 4_294_967_295) {
                    throw new DomainException('El reingreso superaría el máximo de existencias permitido.');
                }
                $producto->existencias_actuales += $recibidas;
                $producto->save();
            }
            $detalle->update([
                'cantidad_reingresada' => $recibidas,
                'reingresado_en' => now(),
                'reingresado_por' => $usuario->id,
                'nota_reingreso' => $nota === '' ? null : $nota,
            ]);
            ServicioRegistroAuditoria::registrar(
                accion: 'devolucion_reingresada',
                tipoModelo: 'DetallePedido',
                modeloId: $detalle->id,
                productoId: $detalle->producto_id,
                campoModificado: 'cantidad_reingresada',
                valorAnterior: (string) $detalle->cantidad_rechazada,
                valorNuevo: (string) $recibidas
            );

            return $detalle;
        });
    }
}
