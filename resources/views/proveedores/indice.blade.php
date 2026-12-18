@extends('layouts.app')

@section('title', 'Proveedores')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por razón social o RUC..."
        restablecer-ruta="proveedores.index"
        crear-ruta="proveedores.create"
        crear-etiqueta="Nuevo proveedor" />

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Razón social</th>
                        <th>RUC</th>
                        <th>Contacto</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proveedores as $proveedor)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $proveedor->razon_social }}</p>
                                @if ($proveedor->direccion)
                                    <p class="text-xs text-muted">{{ $proveedor->direccion }}</p>
                                @endif
                            </td>
                            <td class="text-muted">{{ $proveedor->ruc ?? '—' }}</td>
                            <td class="text-muted">
                                <p>{{ $proveedor->nombre_contacto ?? '—' }}</p>
                                @if ($proveedor->telefono)
                                    <p class="text-xs">{{ $proveedor->telefono }}</p>
                                @endif
                            </td>
                            <td><x-ui.insignia-estado :activo="$proveedor->esta_activo" /></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('proveedores.edit', $proveedor) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>
                                    <x-ui.alternar-estado :accion="route('proveedores.alternar', $proveedor)" :activo="$proveedor->esta_activo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-muted">No se encontraron proveedores.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $proveedores->links() }}</div>

@endsection