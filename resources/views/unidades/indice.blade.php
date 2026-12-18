@extends('layouts.app')

@section('title', 'Unidades de medida')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por nombre o abreviatura..."
        restablecer-ruta="unidades.index"
        crear-ruta="unidades.create"
        crear-etiqueta="Nueva unidad"
        :con-estado="false" />

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Unidad</th>
                        <th>Abreviatura</th>
                        <th>Productos</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($unidades as $unidad)
                        <tr>
                            <td class="font-medium text-ink">{{ $unidad->nombre }}</td>
                            <td>
                                <span class="rounded-md bg-forest-50 px-2 py-1 font-mono text-xs font-semibold text-forest">{{ $unidad->abreviatura }}</span>
                            </td>
                            <td class="text-muted">{{ $unidad->products_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('unidades.edit', $unidad) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>

                                    @if ($unidad->products_count > 0)
                                        <button type="button" disabled
                                                title="No se puede eliminar: tiene productos asociados"
                                                class="btn btn-secondary !px-3 !py-1.5 !text-xs cursor-not-allowed opacity-40">
                                            Eliminar
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('unidades.destroy', $unidad) }}" class="inline"
                                              onsubmit="return confirm('¿Eliminar esta unidad? Esta acción no se puede deshacer.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-ghost !px-3 !py-1.5 !text-xs">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-muted">No se encontraron unidades de medida.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $unidades->links() }}</div>

@endsection