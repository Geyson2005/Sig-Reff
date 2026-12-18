@extends('layouts.app')

@section('title', 'Saldos pendientes')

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
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Saldos pendientes</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-amber-700">{{ number_format($resumen['lineas']) }}</p>
        </div>

        <div class="card-panel relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-amber-500"></span>
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Unidades pendientes</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-amber-700">{{ number_format($resumen['unidades']) }}</p>
        </div>

        <div class="card-panel relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-forest"></span>
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Clientes con saldos</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-ink">{{ number_format($resumen['clientes']) }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('pedidos-pendientes.index') }}" class="my-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="search" name="busqueda" value="{{ $busqueda }}" placeholder="Buscar por cliente, producto o pedido..."
            class="brand-input sm:max-w-sm" aria-label="Buscar">

        <select name="estado" class="brand-input sm:!w-48" aria-label="Estado del saldo">
            @foreach ($filtros as $clave => $etiqueta)
                <option value="{{ $clave }}" @selected($estado === $clave)>{{ $etiqueta }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-primary">Filtrar</button>

        @if ($busqueda !== '' || $estado !== 'pendiente')
            <a href="{{ route('pedidos-pendientes.index') }}" class="btn btn-secondary">Limpiar</a>
        @endif
    </form>

    <form id="formulario-reprogramar" method="POST" action="{{ route('pedidos-pendientes.reprogramar') }}">
        @csrf
    </form>

    <div class="mb-3 flex flex-wrap items-center gap-3">
        <button type="submit" form="formulario-reprogramar" id="reprogramar-boton" class="btn btn-primary" disabled>
            Reprogramar seleccionados <span id="reprogramar-contador"></span>
        </button>
        
    </div>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-10"><span class="sr-only">Seleccionar</span></th>
                        <th>Cliente</th>
                        <th>Producto</th>
                        <th>Pendiente</th>
                        <th>Pedido original</th>
                        <th>Desde</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($filas as $fila)
                        @php
                            $saldo = $fila['saldo'];
                            $pendiente = $saldo->estado === 'pendiente';
                        @endphp

                        <tr @class(['bg-amber-50' => $pendiente])>
                            <td>
                                @if ($pendiente)
                                    <input type="checkbox" name="saldos[]" value="{{ $saldo->id }}" form="formulario-reprogramar"
                                           class="saldo-casilla h-5 w-5 rounded border-line" data-cliente="{{ $saldo->cliente_id }}"
                                           aria-label="Seleccionar el saldo de {{ $saldo->producto->nombre ?? 'producto' }}">
                                @endif
                            </td>

                            <td>{{ $saldo->cliente->razon_social ?? '—' }}</td>

                            <td>
                                <p class="font-medium text-ink">{{ $saldo->producto->nombre ?? '—' }}</p>
                                <p class="font-mono text-xs text-muted">{{ $saldo->producto->sku ?? '' }}</p>
                            </td>

                            <td class="whitespace-nowrap">
                                <span class="font-display text-lg font-bold {{ $pendiente ? 'text-amber-700' : 'text-ink' }}">{{ number_format($saldo->cantidad_pendiente) }}</span>
                                <span class="text-xs text-muted">{{ $saldo->producto->unidad->abreviatura ?? '' }}</span>
                            </td>

                            <td class="text-sm">
                                @if ($fila['pedido'])
                                    <a href="{{ route('pedidos.show', $fila['pedido']) }}" class="font-mono font-semibold text-forest underline">{{ $fila['pedido']->codigo }}</a>
                                @else
                                    —
                                @endif
                                @if ($fila['motivo'])
                                    <p class="text-xs text-muted">{{ $fila['motivo'] }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap text-xs text-muted">{{ $saldo->created_at->format('d/m/Y') }}</td>

                            <td>
                                @if ($pendiente)
                                    <span class="inline-flex rounded-full border border-amber-300 bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Pendiente</span>
                                @elseif ($saldo->estado === 'reprogramado')
                                    <span class="inline-flex rounded-full bg-forest-50 px-2.5 py-1 text-xs font-medium text-forest">Reprogramado</span>
                                    @if ($saldo->pedidoReprogramado)
                                        <p class="mt-1 text-xs">
                                            <a href="{{ route('pedidos.show', $saldo->pedidoReprogramado) }}" class="font-mono font-semibold text-forest underline">{{ $saldo->pedidoReprogramado->codigo }}</a>
                                        </p>
                                    @endif
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-muted">Cancelado</span>
                                @endif
                            </td>

                            <td>
                                <div class="flex justify-end">
                                    @if ($pendiente)
                                        <form method="POST" action="{{ route('pedidos-pendientes.cancelar', $saldo) }}"
                                              onsubmit="return confirm('¿Cancelar este saldo? El cliente ya no recibirá estas unidades. No se puede deshacer.')">
                                            @csrf
                                            <button type="submit" class="btn btn-danger-ghost !px-3 !py-1.5 !text-xs">Cancelar saldo</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">Cerrado</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-muted">
                                @if ($estado === 'pendiente' && $busqueda === '')
                                    No hay saldos pendientes. 
                                @else
                                    No hay saldos que coincidan con el filtro.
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

@push('scripts')
    <script>
        (function () {
            var casillas = document.querySelectorAll('.saldo-casilla');
            var boton = document.getElementById('reprogramar-boton');
            var contador = document.getElementById('reprogramar-contador');

            if (!boton) { return; }

            // Solo se pueden reprogramar juntos los saldos de un mismo cliente.
            function actualizarSeleccion() {
                var seleccionadas = Array.prototype.filter.call(casillas, function (casilla) { return casilla.checked; });
                var cliente = seleccionadas.length ? seleccionadas[0].getAttribute('data-cliente') : null;

                Array.prototype.forEach.call(casillas, function (casilla) {
                    casilla.disabled = cliente !== null && casilla.getAttribute('data-cliente') !== cliente && !casilla.checked;
                });

                boton.disabled = seleccionadas.length === 0;
                contador.textContent = seleccionadas.length ? '(' + seleccionadas.length + ')' : '';
            }

            Array.prototype.forEach.call(casillas, function (casilla) { casilla.addEventListener('change', actualizarSeleccion); });
            actualizarSeleccion();
        })();
    </script>
@endpush
