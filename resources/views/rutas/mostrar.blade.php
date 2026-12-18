@extends('layouts.app')

@section('title', 'Ruta ' . $ruta->codigo)


@section('content')

    @php $esPlanificada = $ruta->estado === 'planificada'; @endphp

    <x-ui.tarjeta class="mb-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Ruta</p>
                <p class="font-display text-2xl font-extrabold text-ink">{{ $ruta->codigo }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.estado-ruta :estado="$ruta->estado" />

                @if ($esPlanificada)
                    <a href="{{ route('rutas.edit', $ruta) }}" class="btn btn-secondary">Editar</a>

                    <form method="POST" action="{{ route('rutas.cancelar', $ruta) }}"
                        onsubmit="return confirm('¿Cancelar la ruta? Sus pedidos volverán al mapa para asignarse de nuevo.')">
                        @csrf
                        <button type="submit" class="btn btn-danger-ghost border border-danger/30">Cancelar ruta</button>
                    </form>
                @endif
            </div>
        </div>

        <dl class="mt-4 grid gap-4 border-t border-line pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-muted">Fecha</dt>
                <dd class="font-medium text-ink">{{ $ruta->fecha_ruta->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="text-muted">Camión</dt>
                <dd class="font-mono font-medium text-ink">{{ $ruta->camion->placa }}</dd>
                @if ($ruta->camion->marca)
                    <dd class="text-xs text-muted">{{ $ruta->camion->marca }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-muted">Chofer</dt>
                <dd class="font-medium text-ink">{{ $ruta->chofer->nombre ?? 'Sin chofer' }}</dd>
            </div>
            <div>
                <dt class="text-muted">Pedidos asignados</dt>
                <dd class="font-medium text-ink">{{ $asignados->count() }}</dd>
            </div>
        </dl>
    </x-ui.tarjeta>

    <x-ui.tarjeta titulo="Capacidad del camión" class="mb-6">
        <div class="grid gap-6 md:grid-cols-2">
            <x-ui.barra-capacidad etiqueta="Peso"
                            :porcentaje="$resumen['peso']['porcentaje']"
                            :utilizado="$resumen['peso']['etiqueta_utilizado']"
                            :maximo="$resumen['peso']['etiqueta_maximo']"
                            unidad="kg" />

            <x-ui.barra-capacidad etiqueta="Volumen"
                            :porcentaje="$resumen['volumen']['porcentaje']"
                            :utilizado="$resumen['volumen']['etiqueta_utilizado']"
                            :maximo="$resumen['volumen']['etiqueta_maximo']"
                            unidad="m³" />
        </div>

        
    </x-ui.tarjeta>

    <x-ui.tarjeta titulo="Pedidos de la ruta" :relleno="false" class="mb-6">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Visita</th>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Peso</th>
                        <th>Volumen</th>
                        @unless ($esPlanificada)
                            <th>Entrega</th>
                        @endunless
                        @if ($esPlanificada)
                            <th class="!text-right">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($asignados as $fila)
                        <tr>
                            <td class="text-muted">{{ $fila['secuencia'] }}</td>
                            <td>
                                <a href="{{ route('pedidos.show', $fila['pedido']) }}" class="font-mono font-semibold text-forest underline">{{ $fila['pedido']->codigo }}</a>
                            </td>
                            <td>{{ $fila['pedido']->cliente->razon_social ?? '—' }}</td>
                            <td class="text-muted">{{ \App\Support\Carga::formatear($fila['peso_kg']) }} kg</td>
                            <td class="text-muted">{{ \App\Support\Carga::formatear($fila['volumen_m3'], 4) }} m³</td>
                            @unless ($esPlanificada)
                                <td>
                                    @php $entrega = $fila['estado_entrega']; @endphp

                                    @if ($entrega === 'pendiente')
                                        <span class="text-xs text-muted">Pendiente</span>
                                    @else
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-forest-50 text-forest' => $entrega === 'entregado',
                                            'bg-amber-50 text-amber-700' => $entrega !== 'entregado',
                                        ])>{{ \App\Models\PedidoRuta::ETIQUETAS_ENTREGA[$entrega] ?? $entrega }}</span>

                                        @if ($fila['entregado_en'])
                                            <p class="mt-1 text-xs text-muted">{{ $fila['entregado_en']->format('d/m/Y H:i') }}</p>
                                        @endif

                                        @if ($fila['comprobante'])
                                            @if ($fila['comprobante']->tiene_rechazo_parcial && $fila['comprobante']->motivo_rechazo)
                                                <p class="mt-1 text-xs text-amber-700">{{ $fila['comprobante']->motivo_rechazo }}</p>
                                            @endif

                                            <a href="{{ route('entregas.foto', $fila['comprobante']) }}" target="_blank" rel="noopener"
                                               class="mt-1 inline-block text-xs font-medium text-forest underline">Ver guía firmada</a>
                                        @endif
                                    @endif
                                </td>
                            @endunless
                            @if ($esPlanificada)
                                <td>
                                    <div class="flex justify-end">
                                        <form method="POST" action="{{ route('rutas.pedidos.destroy', [$ruta, $fila['pedido']]) }}"
                                              onsubmit="return confirm('¿Quitar este pedido de la ruta? Volverá al mapa.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-ghost !px-3 !py-1.5 !text-xs">Quitar</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-muted">Esta ruta todavía no tiene pedidos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    @if ($esPlanificada)
        <x-ui.tarjeta titulo="Pedidos aprobados disponibles" :relleno="false">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Peso</th>
                            <th>Volumen</th>
                            <th>Capacidad</th>
                            <th class="!text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($disponible as $fila)
                            <tr>
                                <td>
                                    <a href="{{ route('pedidos.show', $fila['pedido']) }}" class="font-mono font-semibold text-forest underline">{{ $fila['pedido']->codigo }}</a>
                                </td>
                                <td>{{ $fila['pedido']->cliente->razon_social ?? '—' }}</td>
                                <td class="text-muted">{{ \App\Support\Carga::formatear($fila['peso_kg']) }} kg</td>
                                <td class="text-muted">{{ \App\Support\Carga::formatear($fila['volumen_m3'], 4) }} m³</td>
                                <td>
                                    @if ($fila['cabe'])
                                        <span class="rounded-md bg-forest-50 px-2 py-1 text-xs font-medium text-forest">Cabe</span>
                                    @else
                                        <span class="rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">
                                            @if ($fila['etiqueta_exceso_peso'] && $fila['etiqueta_exceso_volumen'])
                                                Excede peso y volumen
                                            @elseif ($fila['etiqueta_exceso_peso'])
                                                Excede el peso (+{{ $fila['etiqueta_exceso_peso'] }} kg)
                                            @else
                                                Excede el volumen (+{{ $fila['etiqueta_exceso_volumen'] }} m³)
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end">
                                        <form method="POST" action="{{ route('rutas.pedidos.store', $ruta) }}">
                                            @csrf
                                            <input type="hidden" name="pedido_id" value="{{ $fila['pedido']->id }}">
                                            <button type="submit"
                                                    @class(['btn !px-3 !py-1.5 !text-xs', 'btn-primary' => $fila['cabe'], 'btn-secondary' => ! $fila['cabe']])>
                                                Asignar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-muted">
                                    No hay pedidos aprobados sin ruta. Revisa los pendientes en
                                    <a href="{{ route('pedidos.index') }}" class="font-medium text-forest underline">Pedidos</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.tarjeta>

        
    @endif

    <div class="mt-6">
        <a href="{{ route('rutas.index') }}" class="btn btn-secondary">← Volver a las rutas</a>
    </div>

@endsection