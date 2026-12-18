@extends('layouts.app')

@section('title', 'Importaciones')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por código o proveedor..."
        restablecer-ruta="importaciones.index"
        crear-ruta="importaciones.create"
        crear-etiqueta="Nueva importación"
        :con-estado="false">
        <x-slot:filtros>
            <select name="proveedor_id" aria-label="Proveedor" class="brand-input sm:!w-60">
                <option value="">Todos los proveedores</option>
                @foreach ($proveedores as $proveedor)
                    <option value="{{ $proveedor->id }}" @selected((string) request('proveedor_id') === (string) $proveedor->id)>
                        {{ $proveedor->razon_social }}
                    </option>
                @endforeach
            </select>
        </x-slot:filtros>
    </x-ui.barra-listado>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>Productos</th>
                        <th>Unidades</th>
                        <th>Registrado por</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($importaciones as $importacion)
                        <tr>
                            <td class="font-mono font-semibold text-ink">{{ $importacion->codigo }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $importacion->fecha_importacion->format('d/m/Y') }}</td>
                            <td>{{ $importacion->proveedor->razon_social ?? '—' }}</td>
                            <td class="text-muted">{{ $importacion->detalles_count }}</td>
                            <td class="font-medium text-ink">{{ number_format((int) $importacion->detalles_sum_cantidad) }}</td>
                            <td class="text-muted">{{ $importacion->usuario->nombre ?? '—' }}</td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('importaciones.show', $importacion) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Ver detalle</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-muted">Aún no hay importaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $importaciones->links() }}</div>

@endsection
