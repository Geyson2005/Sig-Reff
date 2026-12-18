<?php

namespace App\Services;

use App\Models\ComprobanteEntrega;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\PedidoPendiente;
use App\Models\Usuario;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServicioPedidoPendiente
{
    public const FILTROS = [
        'pendiente' => 'Pendientes',
        'reprogramado' => 'Reprogramados',
        'cancelado' => 'Cancelados',
        'todos' => 'Todos',
    ];

    public function crearPorRechazo(DetallePedido $detalle, int $clienteId): PedidoPendiente
    {
        $saldo = PedidoPendiente::query()->firstOrCreate(
            ['detalle_pedido_id' => $detalle->id],
            [
                'producto_id' => $detalle->producto_id,
                'cliente_id' => $clienteId,
                'cantidad_pendiente' => $detalle->cantidad_rechazada,
                'estado' => 'pendiente',
            ]
        );

        if ($saldo->wasRecentlyCreated) {
            ServicioRegistroAuditoria::registrar(
                'saldo_creado',
                'PedidoPendiente',
                $saldo->id,
                $detalle->producto_id,
                'cantidad_pendiente',
                null,
                (string) $saldo->cantidad_pendiente
            );
        }

        return $saldo;
    }

    public function paginar(string $estado, string $busqueda, int $porPagina = 15): LengthAwarePaginator
    {
        $estado = array_key_exists($estado, self::FILTROS) ? $estado : 'pendiente';
        $patron = '%'.addcslashes($busqueda, '%_\\').'%';

        $pagina = PedidoPendiente::query()
            ->with(['cliente', 'producto.unidad', 'detallePedido.pedido', 'pedidoReprogramado'])
            ->when($estado !== 'todos', fn (Builder $consulta) => $consulta->where('estado', $estado))
            ->when($busqueda !== '', function (Builder $consulta) use ($patron) {
                $consulta->where(function (Builder $interna) use ($patron) {
                    $interna->whereHas('cliente', fn (Builder $cliente) => $cliente->where('razon_social', 'like', $patron))
                        ->orWhereHas('producto', fn (Builder $producto) => $producto->where('nombre', 'like', $patron)->orWhere('sku', 'like', $patron))
                        ->orWhereHas('detallePedido.pedido', fn (Builder $pedido) => $pedido->where('codigo', 'like', $patron));
                });
            })
            ->when(
                $estado === 'pendiente',
                // Primero lo que espera hace más tiempo.
                fn (Builder $consulta) => $consulta->orderBy('created_at'),
                fn (Builder $consulta) => $consulta->orderByRaw("(estado = 'pendiente') DESC")->orderByDesc('updated_at')
            )
            ->orderBy('id')
            ->paginate($porPagina)
            ->withQueryString();

        $pedidosIds = $pagina->getCollection()->map(fn (PedidoPendiente $saldo) => $saldo->detallePedido?->pedido_id)->filter()->unique()->all();
        $comprobantes = ComprobanteEntrega::query()->whereIn('pedido_id', $pedidosIds)->get()->keyBy('pedido_id');

        $pagina->setCollection($pagina->getCollection()->map(function (PedidoPendiente $saldo) use ($comprobantes) {
            $pedido = $saldo->detallePedido?->pedido;

            return [
                'saldo' => $saldo,
                'pedido' => $pedido,
                'motivo' => $pedido ? $comprobantes->get($pedido->id)?->motivo_rechazo : null,
            ];
        }));

        return $pagina;
    }

    public function resumenPendiente(): array
    {
        $base = PedidoPendiente::query()->where('estado', 'pendiente');

        return [
            'lineas' => (clone $base)->count(),
            'unidades' => (int) (clone $base)->sum('cantidad_pendiente'),
            'clientes' => (clone $base)->distinct()->count('cliente_id'),
        ];
    }

    public function reprogramar(array $ids, Usuario $usuario): array
    {
        return DB::transaction(function () use ($ids, $usuario) {
            $ids = array_values(array_unique(array_map('intval', $ids)));
            sort($ids);

            // Se bloquean en orden de id para no cruzarse con otro usuario.
            $saldos = PedidoPendiente::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->with(['producto', 'cliente', 'detallePedido.pedido'])
                ->get();

            if ($ids === [] || $saldos->count() !== count($ids)) {
                throw new DomainException('Alguno de los saldos seleccionados ya no existe.');
            }

            foreach ($saldos as $saldo) {
                if ($saldo->estado !== 'pendiente') {
                    throw new DomainException(sprintf(
                        'El saldo de «%s» %s.',
                        $saldo->producto->nombre ?? 'producto',
                        $saldo->estado === 'reprogramado' ? 'ya fue reprogramado y no se puede reprogramar otra vez' : 'fue cancelado y no se puede reprogramar'
                    ));
                }
            }

            if ($saldos->pluck('cliente_id')->unique()->count() !== 1) {
                throw new DomainException('Los saldos seleccionados deben ser del mismo cliente.');
            }

            $cliente = $saldos->first()->cliente;

            if ($cliente === null || ! $cliente->esta_activo) {
                throw new DomainException('El cliente de estos saldos está desactivado: actívalo para reprogramar.');
            }

            // Un mismo producto de varios pedidos se junta en una sola línea.
            $porProducto = [];

            foreach ($saldos as $saldo) {
                if (! $saldo->producto || ! $saldo->producto->esta_activo) {
                    throw new DomainException(sprintf('El producto «%s» está desactivado: no se puede reprogramar su saldo.', $saldo->producto->nombre ?? 'producto'));
                }

                $porProducto[$saldo->producto_id]['producto'] = $saldo->producto;
                $porProducto[$saldo->producto_id]['cantidad'] = ($porProducto[$saldo->producto_id]['cantidad'] ?? 0) + $saldo->cantidad_pendiente;
                $porProducto[$saldo->producto_id]['origenes'][] = $saldo->detallePedido?->pedido?->codigo ?? 'pedido anterior';
            }

            $origenes = $saldos->map(fn (PedidoPendiente $saldo) => $saldo->detallePedido?->pedido?->codigo)->filter()->unique()->values()->all();

            $pedido = Pedido::create([
                'cliente_id' => $cliente->id,
                'origen' => 'manual',
                'estado' => 'pendiente_revision',
                'creado_por' => $usuario->id,
                'notas' => Str::limit('Reprogramación de saldos pendientes de: '.implode(', ', $origenes), 250, '…'),
            ]);

            $advertencias = [];
            $unidades = 0;

            foreach ($porProducto as $productoId => $datos) {
                $pedido->detalles()->create([
                    'producto_id' => $productoId,
                    'cantidad_solicitada' => $datos['cantidad'],
                    'texto_original' => Str::limit('Saldo pendiente de '.implode(', ', array_unique($datos['origenes'])), 250, '…'),
                ]);

                $unidades += $datos['cantidad'];
                $disponible = $datos['producto']->existencias_actuales - $datos['producto']->existencias_comprometidas;

                if ($disponible < $datos['cantidad']) {
                    $advertencias[] = sprintf(
                        'Stock disponible de «%s»: %d (se necesitan %d). Podrás aprobar el pedido cuando el almacén reingrese la mercadería.',
                        $datos['producto']->nombre,
                        max(0, $disponible),
                        $datos['cantidad']
                    );
                }
            }

            foreach ($saldos as $saldo) {
                $saldo->update(['estado' => 'reprogramado', 'pedido_reprogramado_id' => $pedido->id]);

                ServicioRegistroAuditoria::registrar(
                    'saldo_reprogramado',
                    'PedidoPendiente',
                    $saldo->id,
                    $saldo->producto_id,
                    'estado',
                    'pendiente',
                    "reprogramado ({$pedido->codigo})"
                );
            }

            ServicioRegistroAuditoria::registrar(
                'pedido_creado',
                'Pedido',
                $pedido->id,
                null,
                'origen',
                null,
                sprintf('%s: reprogramación de saldos, %d producto(s), %d unidad(es)', $pedido->codigo, count($porProducto), $unidades)
            );

            return ['pedido' => $pedido, 'advertencias' => $advertencias];
        });
    }

    public function cancelar(int $id, Usuario $usuario): PedidoPendiente
    {
        return DB::transaction(function () use ($id) {
            $saldo = PedidoPendiente::query()->whereKey($id)->lockForUpdate()->with('producto')->first();

            if ($saldo === null) {
                throw new DomainException('El saldo ya no existe.');
            }

            if ($saldo->estado !== 'pendiente') {
                throw new DomainException(
                    $saldo->estado === 'reprogramado'
                        ? 'Este saldo ya fue reprogramado: no se puede cancelar.'
                        : 'Este saldo ya estaba cancelado.'
                );
            }

            $saldo->update(['estado' => 'cancelado']);

            ServicioRegistroAuditoria::registrar(
                'saldo_cancelado',
                'PedidoPendiente',
                $saldo->id,
                $saldo->producto_id,
                'estado',
                'pendiente',
                'cancelado'
            );

            return $saldo;
        });
    }

    public function liberarPor(Pedido $pedido): int
    {
        $saldos = PedidoPendiente::query()
            ->where('pedido_reprogramado_id', $pedido->id)
            ->where('estado', 'reprogramado')
            ->orderBy('id')
            ->get();

        foreach ($saldos as $saldo) {
            $saldo->update(['estado' => 'pendiente', 'pedido_reprogramado_id' => null]);

            ServicioRegistroAuditoria::registrar(
                'saldo_liberado',
                'PedidoPendiente',
                $saldo->id,
                $saldo->producto_id,
                'estado',
                "reprogramado ({$pedido->codigo})",
                'pendiente'
            );
        }

        return $saldos->count();
    }
}
