<?php

namespace App\Services;

use App\Models\Pedido;
use App\Support\Carga;

class ServicioMapaLogistico
{
  public function obtenerPanorama(): array
  {
    $pedidos = Pedido::query()
      ->aprobado()
      ->whereDoesntHave('pedidosRuta')
      ->with(['cliente', 'detalles.producto.unidad'])
      ->orderBy('aprobado_en')
      ->orderBy('id')
      ->get();

    $conUbicacion = [];
    $sinUbicacion = [];
    $peso = 0;
    $volumen = 0;

    foreach ($pedidos as $pedido) {
            $carga = $pedido->unidadesCarga();
            $peso += $carga['peso'];
            $volumen += $carga['volumen'];

            $fila = [
                'id' => $pedido->id,
                'codigo' => $pedido->codigo,
                'cliente' => $pedido->cliente?->razon_social ?? '—',
                'direccion' => $pedido->cliente?->direccion,
                'peso_kg' => Carga::pesoKg($carga['peso']),
                'volumen_m3' => Carga::volumenM3($carga['volumen']),
                'url' => route('pedidos.show', $pedido),
                'detalles' => $pedido->detalles
                    ->filter(fn ($detalle) => $detalle->cantidad_comprometida > 0)
                    ->map(fn ($detalle) => [
                        'sku' => $detalle->producto?->sku,
                        'nombre' => $detalle->producto?->nombre ?? '—',
                        'cantidad' => (int) $detalle->cantidad_comprometida,
                        'unidad' => $detalle->producto?->unidad?->abreviatura,
                    ])
                    ->values()
                    ->all(),
            ];

            $coordenadas = $pedido->coordenadas_mapa;

            if ($coordenadas === null) {
                $sinUbicacion[] = $fila + [
                    'url_editar_cliente' => $pedido->cliente ? route('clientes.edit', $pedido->cliente) : null,
                ];

                continue;
            }

            $conUbicacion[] = $fila + $coordenadas;
        }

        return [
            'con_ubicacion' => $conUbicacion,
            'sin_ubicacion' => $sinUbicacion,
            'totales' => [
                'pedidos' => count($conUbicacion) + count($sinUbicacion),
                'con_ubicacion' => count($conUbicacion),
                'sin_ubicacion' => count($sinUbicacion),
                'peso_kg' => Carga::pesoKg($peso),
                'volumen_m3' => Carga::volumenM3($volumen),
            ],
            'generado_en' => now()->format('H:i:s'),
        ];
    }
}
