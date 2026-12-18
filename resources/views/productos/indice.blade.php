@extends('layouts.app')

@section('title', 'Productos')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por nombre o SKU..."
        restablecer-ruta="productos.index"
        crear-ruta="productos.create"
        crear-etiqueta="Nuevo producto">
        <x-slot:filtros>
            <select name="categoria_id" aria-label="Categoría" class="brand-input sm:!w-52">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>
                        {{ $categoria->nombre }}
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
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Peso / Volumen</th>
                        <th>Stock</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $producto)
                        @php
                            $existencias = $producto->existencias_actuales;
                            $esAgotado = $existencias === 0;
                            $esBajo = ! $esAgotado && $existencias <= $producto->existencias_minimas;
                        @endphp
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $producto->nombre }}</p>
                                <p class="font-mono text-xs text-muted">{{ $producto->sku }}</p>
                            </td>
                            <td class="text-muted">{{ $producto->categoria->nombre ?? '—' }}</td>
                            <td class="text-muted">
                                <p>{{ $producto->peso_unitario_kg }} kg</p>
                                <p class="text-xs">{{ $producto->volumen_unitario_m3 }} m³</p>
                            </td>
                            <td>
                                <p class="font-medium text-ink ">
                                    {{ number_format($existencias) }}
                                    <span class="text-xs font-normal text-muted">{{ $producto->unidad->abreviatura ?? '' }}</span>
                                </p>
                                <p class="text-xs text-muted"></p>
                                @if ($esAgotado)
                                    <span class="mt-1 inline-block rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 text-center">Sin stock</span>
                                @elseif ($esBajo)
                                    <span class="mt-1 inline-block rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Stock bajo</span>
                                @endif
                            </td>
                            <td><x-ui.insignia-estado :activo="$producto->esta_activo" /></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('productos.edit', $producto) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>
                                    <x-ui.alternar-estado :accion="route('productos.alternar', $producto)" :activo="$producto->esta_activo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-muted">No se encontraron productos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $productos->links() }}</div>

@endsection