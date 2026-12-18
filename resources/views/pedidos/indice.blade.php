@extends('layouts.app')

@section('title', 'Pedidos')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por código o cliente..."
        restablecer-ruta="pedidos.index"
        crear-ruta="pedidos.create"
        crear-etiqueta="Nuevo pedido manual"
        :estado-opciones="\App\Models\Pedido::ETIQUETAS_ESTADO">
        <x-slot:filtros>
            <select name="origen" aria-label="Origen" class="brand-input sm:!w-56">
                <option value="">Todos los orígenes</option>
                @foreach (\App\Models\Pedido::ETIQUETAS_ORIGEN as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(request('origen') === $valor)>{{ $etiqueta }}</option>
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
                        <th>Cliente</th>
                        <th>Origen</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th>Registrado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pedidos as $pedido)
                        <tr>
                            <td class="font-mono font-semibold text-ink">{{ $pedido->codigo }}</td>
                            <td>{{ $pedido->cliente->razon_social ?? '—' }}</td>
                            <td class="text-muted">
                                <p>{{ $pedido->etiqueta_origen }}</p>
                                @if ($pedido->requiere_revision_manual && $pedido->estado === 'pendiente_revision')
                                    <span class="mt-1 inline-block rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Revisar con atención</span>
                                @endif
                            </td>
                            <td class="text-muted">
                                <p>{{ $pedido->detalles_count }} producto(s)</p>
                                <p class="text-xs">{{ number_format((int) $pedido->detalles_sum_cantidad_solicitada) }} unidad(es)</p>
                            </td>
                            <td><x-ui.estado-pedido :estado="$pedido->estado" /></td>
                            <td class="whitespace-nowrap text-muted">{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="flex justify-end">
                                    @if (\Illuminate\Support\Facades\Route::has('pedidos.show'))
                                        <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">
                                            {{ $pedido->estado === 'pendiente_revision' ? 'Revisar' : 'Ver' }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-muted">Aún no hay pedidos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $pedidos->links() }}</div>

@endsection
