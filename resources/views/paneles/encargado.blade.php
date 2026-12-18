@extends('layouts.app')
@section('title', 'Panel de Encargado')
@section('content')
    <x-ui.alerta-devoluciones :resumen="$devoluciones" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.tarjeta-estadistica etiqueta="Clientes activos" :valor="$clientesActivos"  />
        <x-ui.tarjeta-estadistica etiqueta="Productos activos" :valor="$productosActivos"  />
        <x-ui.tarjeta-estadistica etiqueta="Bajo stock mínimo" :valor="$productosConExistenciasBajas"  tono="amber" />
        <x-ui.tarjeta-estadistica etiqueta="Pedidos por revisar" :valor="$pedidosPendientes"  />
    </div>

    <x-ui.tarjeta titulo="Productos con stock bajo" :relleno="false" class="mt-6">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Stock actual</th>
                        <th>Stock mínimo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($listaExistenciasBajas as $producto)
                        <tr>
                            <td class="font-medium text-muted">{{ $producto->sku }}</td>
                            <td>{{ $producto->nombre }}</td>
                            <td>
                                <span class="rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">
                                    {{ number_format($producto->existencias_actuales) }} {{ $producto->unidad->abreviatura ?? '' }}
                                </span>
                            </td>
                            <td class="text-muted">{{ number_format($producto->existencias_minimas) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-muted">Ningún producto está por debajo de su stock mínimo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

@endsection