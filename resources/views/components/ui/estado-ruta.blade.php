@props(['estado'])

@php
    $estilos = [
        'planificada' => 'bg-lime-soft/40 text-forest-dark',
        'en_curso' => 'bg-forest text-white',
        'completada' => 'bg-forest-100 text-forest-dark',
        'cancelado' => 'bg-gray-100 text-muted',
    ];
@endphp

<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $estilos[$estado] ?? 'bg-gray-100 text-muted' }}">
    {{ \App\Models\Ruta::ETIQUETAS_ESTADO[$estado] ?? $estado }}
</span>