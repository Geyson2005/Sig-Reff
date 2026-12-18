@extends('layouts.app')

@section('title', 'Bitácora de Auditoría')

@section('content')

    <x-ui.tarjeta class="mb-6">
        <form method="GET" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto]">
            <x-ui.campo etiqueta="Producto" nombre="producto_id">
                <select id="producto_id" name="producto_id" class="brand-input">
                    <option value="">Todos los productos</option>
                    @foreach ($productos as $producto)
                        <option value="{{ $producto->id }}" @selected((string) request('producto_id') === (string) $producto->id)>
                            {{ $producto->sku }} · {{ $producto->nombre }}
                        </option>
                    @endforeach
                </select>
            </x-ui.campo>

            <x-ui.campo etiqueta="Tipo de acción" nombre="accion">
                <select id="accion" name="accion" class="brand-input">
                    <option value="">Todas las acciones</option>
                    @foreach ($acciones as $accion)
                        <option value="{{ $accion }}" @selected(request('accion') === $accion)>{{ $accion }}</option>
                    @endforeach
                </select>
            </x-ui.campo>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('auditoria.index') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </x-ui.tarjeta>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Usuario</th>
                        <th>Acción</th>
                        <th>Producto</th>
                        <th>Campo</th>
                        <th>Valor anterior</th>
                        <th>Valor nuevo</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registros as $registro)
                        <tr>
                            <td class="whitespace-nowrap">{{ $registro->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $registro->usuario->nombre ?? 'Sistema' }}</td>
                            <td>
                                <span class="rounded-md bg-forest-50 px-2 py-1 text-xs font-medium text-forest">{{ $registro->accion }}</span>
                            </td>
                            <td>{{ $registro->producto->nombre ?? '—' }}</td>
                            <td class="text-muted">{{ $registro->campo_modificado ?? '—' }}</td>
                            <td class="font-mono text-xs text-danger">{{ $registro->valor_anterior ?? '—' }}</td>
                            <td class="font-mono text-xs text-forest">{{ $registro->valor_nuevo ?? '—' }}</td>
                            <td class="text-xs text-muted">{{ $registro->direccion_ip }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-muted">No hay registros que coincidan con los filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">
        {{ $registros->links() }}
    </div>

@endsection