@extends('layouts.app')

@section('title', 'Liquidación')

@section('content')

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-danger/30 bg-red-50 px-4 py-3 text-sm text-danger" role="alert">
            @foreach ($errors->all() as $mensaje)
                <p>{{ $mensaje }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card-panel relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-amber-500"></span>
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Devoluciones por reingresar</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-amber-700">{{ number_format($resumen['lineas']) }}</p>
        </div>

        <div class="card-panel relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-forest"></span>
            <p class="text-xs font-medium uppercase tracking-wide text-muted">La más antigua</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-ink">
                @if ($resumen['dias_antiguedad'] === null)
                    —
                @elseif ($resumen['dias_antiguedad'] === 0)
                    Hoy
                @else
                    {{ $resumen['dias_antiguedad'] }} día(s)
                @endif
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('liquidacion.index') }}" class="my-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="search" name="busqueda" value="{{ $busqueda }}" placeholder="Buscar por pedido, cliente o producto..."
                class="brand-input sm:max-w-sm" aria-label="Buscar">

        <select name="estado" class="brand-input sm:!w-48" aria-label="Estado de la devolución">
            @foreach ($filtros as $clave => $etiqueta)
                <option value="{{ $clave }}" @selected($estado === $clave)>{{ $etiqueta }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-primary">Filtrar</button>

        @if ($busqueda !== '' || $estado !== 'pendiente')
            <a href="{{ route('liquidacion.index') }}" class="btn btn-secondary">Limpiar</a>
        @endif
    </form>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Producto</th>
                        <th>Devuelto</th>
                        <th>Motivo y chofer</th>
                        <th>Estado</th>
                        <th class="min-w-[16rem]">Reingreso al almacén</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filas as $fila)
                        @php
                            $detalle = $fila['detalle'];
                            $pendiente = $detalle->reingresado_en === null;
                        @endphp

                        <tr @class(['bg-amber-50' => $pendiente])>
                            <td>
                                <a href="{{ route('pedidos.show', $detalle->pedido) }}" class="font-mono font-semibold text-forest underline">{{ $detalle->pedido->codigo }}</a>
                                @if ($fila['entregado_en'])
                                    <p class="mt-1 text-xs text-muted">Entrega: {{ $fila['entregado_en'] }}</p>
                                @endif
                                @if ($fila['comprobante'])
                                    <a href="{{ route('entregas.foto', $fila['comprobante']) }}" target="_blank" rel="noopener"
                                        class="text-xs font-medium text-forest underline">Ver evidencia</a>
                                @endif
                            </td>

                            <td>{{ $detalle->pedido->cliente->razon_social ?? '—' }}</td>

                            <td>
                                <p class="font-medium text-ink">{{ $detalle->producto->nombre ?? '—' }}</p>
                                <p class="font-mono text-xs text-muted">{{ $detalle->producto->sku ?? '' }}</p>
                            </td>

                            <td class="whitespace-nowrap">
                                <span class="font-display text-lg font-bold {{ $pendiente ? 'text-amber-700' : 'text-ink' }}">{{ number_format($detalle->cantidad_rechazada) }}</span>
                                <span class="text-xs text-muted">{{ $detalle->producto->unidad->abreviatura ?? '' }}</span>
                            </td>

                            <td class="text-sm">
                                <p class="text-ink">{{ $fila['motivo'] ?? 'Sin motivo registrado' }}</p>
                                <p class="text-xs text-muted">Chofer: {{ $fila['chofer'] ?? '—' }}</p>
                            </td>

                            <td>
                                @if ($pendiente)
                                    <span class="inline-flex rounded-full border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Por reingresar</span>
                                @else
                                    <span class="inline-flex rounded-full bg-forest-50 px-2.5 py-1 text-xs font-medium text-forest">Reingresada</span>
                                    <p class="mt-1 text-xs text-muted">
                                        Ingresaron {{ number_format($detalle->cantidad_reingresada) }} de {{ number_format($detalle->cantidad_rechazada) }}
                                    </p>
                                    <p class="text-xs text-muted">
                                        {{ $detalle->reingresado_en->format('d/m/Y H:i') }} · {{ $detalle->responsableReingreso->nombre ?? '—' }}
                                    </p>
                                    @if ($detalle->nota_reingreso)
                                        <p class="text-xs text-amber-700">{{ $detalle->nota_reingreso }}</p>
                                    @endif
                                @endif
                            </td>

                            <td>
                                @if ($pendiente)
                                    <form method="POST" action="{{ route('liquidacion.reingresar', $detalle) }}" class="space-y-2"
                                          onsubmit="return confirm('¿Confirmar el reingreso de esta devolución al almacén? No se puede deshacer.')">
                                        @csrf

                                        <div class="flex items-center gap-2">
                                            <label class="sr-only" for="recibidas-{{ $detalle->id }}">Unidades que ingresan al almacén</label>
                                            <input id="recibidas-{{ $detalle->id }}" type="number" name="recibidas" inputmode="numeric" required
                                                   min="0" max="{{ $detalle->cantidad_rechazada }}" value="{{ $detalle->cantidad_rechazada }}"
                                                   class="brand-input !w-24">
                                            <span class="text-xs text-muted">de {{ number_format($detalle->cantidad_rechazada) }}</span>
                                        </div>

                                        <input type="text" name="nota" maxlength="255" aria-label="Observación"
                                                placeholder="Observación" class="brand-input">

                                        <button type="submit" class="btn btn-primary !px-3 !py-1.5 !text-xs">Confirmar reingreso</button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted">Cerrada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-muted">
                                @if ($estado === 'pendiente' && $busqueda === '')
                                    No hay devoluciones por reingresar. 
                                @else
                                    No hay devoluciones que coincidan con el filtro.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $filas->links() }}</div>

@endsection
