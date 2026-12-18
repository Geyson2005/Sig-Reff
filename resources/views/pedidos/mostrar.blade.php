@extends('layouts.app')

@section('title', 'Pedido ' . $pedido->codigo)
@section('content')

    <x-ui.tarjeta class="mb-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Pedido</p>
                <p class="font-display text-2xl font-extrabold text-ink">{{ $pedido->codigo }}</p>
            </div>
            <x-ui.estado-pedido :estado="$pedido->estado" />
        </div>
        
        <dl class="mt-4 grid gap-4 border-t border-line pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-muted">Cliente</dt>
                <dd class="font-medium text-ink">{{ $pedido->cliente->razon_social ?? '—' }}</dd>
                @if ($pedido->cliente?->ruc)
                    <dd class="text-xs text-muted">RUC {{ $pedido->cliente->ruc }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-muted">Origen</dt>
                <dd class="font-medium text-ink">{{ $pedido->etiqueta_origen }}</dd>
            </div>
            <div>
                <dt class="text-muted">Registrado</dt>
                <dd class="font-medium text-ink">{{ $pedido->created_at->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-muted">Registrado por</dt>
                <dd class="font-medium text-ink">{{ $pedido->creador->nombre ?? 'Captura automática' }}</dd>
            </div>
        </dl>
    </x-ui.tarjeta>

    @if ($esPendiente && ($pedido->requiere_revision_manual || ! empty($pedido->lineas_sin_coincidencia)))
        <x-ui.tarjeta class="mb-6 border-amber-200 bg-amber-50" role="alert">
            <p class="font-medium text-amber-700">Revisa este pedido con atención</p>
            <p class="mt-1 text-sm text-amber-700">Comprueba los productos y las cantidades antes de aprobar el pedido.</p>

            @if (! empty($pedido->lineas_sin_coincidencia))
                <p class="mt-3 text-sm font-medium text-amber-700">Líneas que la IA no pudo identificar:</p>
                <ul class="mt-1 list-inside list-disc text-sm text-amber-700">
                    @foreach ($pedido->lineas_sin_coincidencia as $linea)
                        <li>
                            {{ $linea['text'] ?? $linea['texto_original'] ?? '' }}
                            @if (isset($linea['cantidad']))
                                — Cantidad: {{ $linea['cantidad'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.tarjeta>
    @endif

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <div class="lg:sticky lg:top-6">
            @include('pedidos._panel-origen')
        </div>

        <div>
            @if ($esPendiente)
                @include('pedidos._formulario-revision')
            @else
                @include('pedidos._resumen')
            @endif
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('pedidos.index') }}" class="btn btn-secondary">← Volver al listado</a>
    </div>

@endsection
