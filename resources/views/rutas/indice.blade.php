@extends('layouts.app')

@section('title', 'Rutas')


@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por código de ruta o placa..."
        restablecer-ruta="rutas.index"
        crear-ruta="rutas.create"
        crear-etiqueta="Nueva ruta"
        :estado-opciones="\App\Models\Ruta::ETIQUETAS_ESTADO">
        <x-slot:filtros>
            <input type="date" name="fecha" value="{{ request('fecha') }}" aria-label="Fecha de la ruta" class="brand-input sm:!w-44">
        </x-slot:filtros>
    </x-ui.barra-listado>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ruta</th>
                        <th>Fecha</th>
                        <th>Camión</th>
                        <th>Chofer</th>
                        <th>Pedidos</th>
                        <th class="min-w-[9rem]">Peso</th>
                        <th class="min-w-[9rem]">Volumen</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rutas as $ruta)
                        <tr>
                            <td class="font-mono font-semibold text-ink">{{ $ruta->codigo }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $ruta->fecha_ruta->format('d/m/Y') }}</td>
                            <td>
                                <p class="font-mono text-ink">{{ $ruta->camion->placa ?? '—' }}</p>
                                @if ($ruta->camion?->marca)
                                    <p class="text-xs text-muted">{{ $ruta->camion->marca }}</p>
                                @endif
                            </td>
                            <td class="text-muted">{{ $ruta->chofer->nombre ?? 'Sin chofer' }}</td>
                            <td class="text-muted">{{ $ruta->route_orders_count }}</td>
                            <td><x-ui.barra-capacidad etiqueta="Peso" :porcentaje="$ruta->porcentaje_peso" :compacto="true" /></td>
                            <td><x-ui.barra-capacidad etiqueta="Volumen" :porcentaje="$ruta->porcentaje_volumen" :compacto="true" /></td>
                            <td><x-ui.estado-ruta :estado="$ruta->estado" /></td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('rutas.show', $ruta) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Abrir</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-muted">Aún no hay rutas. Crea una para empezar a asignar pedidos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $rutas->links() }}</div>

@endsection