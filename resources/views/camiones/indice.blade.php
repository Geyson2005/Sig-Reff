@extends('layouts.app')

@section('title', 'Camiones')


@section('content')

    @php
        $mapaEstados = [
            'disponible' => ['label' => 'Disponible', 'class' => 'bg-forest-50 text-forest'],
            'en_ruta' => ['label' => 'En ruta', 'class' => 'bg-lime-soft/40 text-forest-dark'],
            'mantenimiento' => ['label' => 'Mantenimiento', 'class' => 'bg-amber-50 text-amber-700'],
        ];
    @endphp

    <x-ui.barra-listado
        texto-ayuda="Buscar por placa o marca..."
        restablecer-ruta="camiones.index"
        crear-ruta="camiones.create"
        crear-etiqueta="Nuevo camión"
        :estado-opciones="['disponible' => 'Disponibles', 'en_ruta' => 'En ruta', 'mantenimiento' => 'En mantenimiento']" />

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Camión</th>
                        <th>Capacidad máxima</th>
                        <th>Chofer por defecto</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($camiones as $camion)
                        @php $insignia = $mapaEstados[$camion->estado] ?? $mapaEstados['disponible']; @endphp
                        <tr>
                            <td>
                                <p class="font-mono font-semibold text-ink">{{ $camion->placa }}</p>
                                @if ($camion->marca)
                                    <p class="text-xs text-muted">{{ $camion->marca }}</p>
                                @endif
                            </td>
                            <td class="text-muted">
                                <p>{{ number_format((float) $camion->peso_maximo_kg, 2) }} kg</p>
                                <p class="text-xs">{{ number_format((float) $camion->volumen_maximo_m3, 3) }} m³</p>
                            </td>
                            <td class="text-muted">{{ $camion->choferPredeterminado->nombre ?? 'Sin asignar' }}</td>
                            <td>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $insignia['class'] }}">{{ $insignia['label'] }}</span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('camiones.edit', $camion) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>

                                    @if ($camion->routes_count > 0)
                                        <button type="button" disabled
                                                title="No se puede eliminar: tiene rutas asociadas. Cámbialo a Mantenimiento."
                                                class="btn btn-secondary !px-3 !py-1.5 !text-xs cursor-not-allowed opacity-40">
                                            Eliminar
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('camiones.destroy', $camion) }}" class="inline"
                                              onsubmit="return confirm('¿Eliminar este camión? Esta acción no se puede deshacer.')">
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
                            <td colspan="5" class="py-10 text-center text-muted">No se encontraron camiones.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $camiones->links() }}</div>

@endsection