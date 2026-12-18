@props(['estado'])

@php
    $estilos = [
        'pendiente_revision' => 'bg-lime-soft/40 text-forest-dark',
        'aprobado' => 'bg-forest-50 text-forest',
        'en_ruta' => 'bg-forest text-white',
        'entregado' => 'bg-forest-100 text-forest-dark',
        'entrega_parcial' => 'bg-amber-50 text-amber-700',
        'rechazado' => 'bg-danger-50 text-danger',
        'cancelado' => 'bg-gray-100 text-muted',
    ];
@endphp

<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $estilos[$estado] ?? 'bg-gray-100 text-muted' }}">
    {{ \App\Models\Pedido::ETIQUETAS_ESTADO[$estado] ?? $estado }}
</span>