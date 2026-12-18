@extends('layouts.app')

@section('title', 'Importación ' . $importacion->codigo)
@section('subtitle', 'Detalle del ingreso de mercadería')

@section('content')

    <div class="grid max-w-4xl gap-6">
        <x-ui.tarjeta>
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-muted">Código</dt>
                    <dd class="font-mono font-semibold text-ink">{{ $importacion->codigo }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Fecha de ingreso</dt>
                    <dd class="font-medium text-ink">{{ $importacion->fecha_importacion->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Proveedor</dt>
                    <dd class="font-medium text-ink">{{ $importacion->proveedor->razon_social ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Registrado por</dt>
                    <dd class="font-medium text-ink">{{ $importacion->usuario->nombre ?? '—' }}</dd>
                </div>
            </dl>

            @if ($importacion->notas)
                <p class="mt-4 border-t border-line pt-4 text-sm text-muted">{{ $importacion->notas }}</p>
            @endif
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Productos ingresados" :relleno="false">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th class="!text-right">Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($importacion->detalles as $detalle)
                            <tr>
                                <td class="font-mono text-xs text-muted">{{ $detalle->producto->sku }}</td>
                                <td>{{ $detalle->producto->nombre }}</td>
                                <td class="text-right font-medium text-ink">
                                    {{ number_format($detalle->cantidad) }}
                                    <span class="text-xs font-normal text-muted">{{ $detalle->producto->unidad->abreviatura ?? '' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-line bg-cream">
                            <td colspan="2" class="px-4 py-3 text-sm font-semibold text-ink">Total de unidades</td>
                            <td class="px-4 py-3 text-right font-display font-bold text-forest">{{ number_format($importacion->detalles->sum('cantidad')) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-ui.tarjeta>

        <div>
            <a href="{{ route('importaciones.index') }}" class="btn btn-secondary">← Volver al listado</a>
        </div>
    </div>

@endsection