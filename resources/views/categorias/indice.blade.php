@extends('layouts.app')

@section('title', 'Categorías')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por nombre..."
        restablecer-ruta="categorias.index"
        crear-ruta="categorias.create"
        crear-etiqueta="Nueva categoría" />

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categorias as $categoria)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $categoria->nombre }}</p>
                                @if ($categoria->descripcion)
                                    <p class="text-xs text-muted">{{ $categoria->descripcion }}</p>
                                @endif
                            </td>
                            <td class="text-muted">{{ $categoria->products_count }}</td>
                            <td>
                                <x-ui.insignia-estado :activo="$categoria->esta_activo" activo-etiqueta="Activa" inactivo-etiqueta="Inactiva" />
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('categorias.edit', $categoria) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>
                                    <x-ui.alternar-estado :accion="route('categorias.alternar', $categoria)" :activo="$categoria->esta_activo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-muted">No se encontraron categorías.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $categorias->links() }}</div>

@endsection