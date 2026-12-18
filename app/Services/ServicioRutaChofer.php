<?php

namespace App\Services;

use App\Models\ComprobanteEntrega;
use App\Models\Ruta as RutaEntrega;
use App\Models\Usuario;
use Illuminate\Support\Collection;

class ServicioRutaChofer
{
    
    public function rutasDeHoy(Usuario $chofer): array
    {
        $rutas = RutaEntrega::query()
            ->where('chofer_id', $chofer->id)
            ->whereDate('fecha_ruta', today())
            ->whereIn('estado', ['planificada', 'en_curso', 'completada'])
            ->with([
                'camion',
                'pedidosRuta' => fn ($consulta) => $consulta->orderBy('orden_secuencia')->orderBy('id'),
                'pedidosRuta.pedido.cliente',
                'pedidosRuta.pedido.detalles.producto.unidad',
            ])
            ->orderBy('id')
            ->get();

        $comprobantes = ComprobanteEntrega::query()
            ->whereIn('ruta_id', $rutas->pluck('id'))
            ->get()
            ->keyBy(fn (ComprobanteEntrega $comprobante) => $comprobante->ruta_id . ':' . $comprobante->pedido_id);

        return [
            'generado_en' => now()->toIso8601String(),
            'hoy' => today()->toDateString(),
            'motivos' => collect(ServicioEntrega::MOTIVOS)
                ->map(fn (string $etiqueta, string $codigo) => ['codigo' => $codigo, 'etiqueta' => $etiqueta])
                ->values()
                ->all(),
            'rutas' => $rutas->map(fn (RutaEntrega $ruta) => $this->datosRuta($ruta, $comprobantes))->values()->all(),
        ];
    }

    
    private function datosRuta(RutaEntrega $ruta, Collection $comprobantes): array
    {
        return [
            'id' => $ruta->id,
            'codigo' => $ruta->codigo,
            'fecha' => $ruta->fecha_ruta->toDateString(),
            'estado' => $ruta->estado,
            'camion' => $ruta->camion?->placa,
            'paradas' => $ruta->pedidosRuta->map(function ($parada) use ($ruta, $comprobantes) {
                $pedido = $parada->pedido;
                $cliente = $pedido->cliente;
                $comprobante = $comprobantes->get($ruta->id . ':' . $pedido->id);
                $detalles = $pedido->detalles->filter(fn ($detalle) => $detalle->cantidad_comprometida > 0)->values();

                return [
                    'pedido_ruta_id' => $parada->id,
                    'secuencia' => $parada->orden_secuencia,
                    'pedido_id' => $pedido->id,
                    'codigo' => $pedido->codigo,
                    'estado_entrega' => $parada->estado_entrega,
                    'cliente' => [
                        'nombre' => $cliente?->razon_social ?? '—',
                        'direccion' => $cliente?->direccion,
                        'telefono' => $cliente?->telefono ?: $cliente?->numero_whatsapp,
                        'lat' => $cliente?->latitud !== null ? (float) $cliente->latitud : null,
                        'lng' => $cliente?->longitud !== null ? (float) $cliente->longitud : null,
                    ],
                    'lineas' => $detalles->map(fn ($detalle) => [
                        'detalle_id' => $detalle->id,
                        'sku' => $detalle->producto?->sku,
                        'nombre' => $detalle->producto?->nombre ?? '—',
                        'unidad' => $detalle->producto?->unidad?->abreviatura,
                        'comprometido' => (int) $detalle->cantidad_comprometida,
                    ])->all(),
                    // Resultado ya registrado en el servidor (para mostrar las paradas cerradas).
                    'resultado' => $comprobante === null ? null : [
                        'estado' => $parada->estado_entrega,
                        'en' => $comprobante->entregado_en?->toIso8601String(),
                        'motivo' => $comprobante->motivo_rechazo,
                        'lineas' => $detalles->map(fn ($detalle) => [
                            'detalle_id' => $detalle->id,
                            'entregado' => (int) $detalle->cantidad_entregada,
                            'rechazado' => (int) $detalle->cantidad_rechazada,
                        ])->all(),
                    ],
                ];
            })->values()->all(),
        ];
    }
}