@props(['etiqueta', 'valor', 'ayuda' => null, 'tono' => 'forest'])

@php
    $acento = $tono === 'amber' ? 'bg-amber-600' : 'bg-forest';
    $valorColor = $tono === 'amber' ? 'text-amber-700' : 'text-ink';
@endphp

<div {{ $attributes->class(['card-panel relative overflow-hidden p-5']) }}>
    <span class="absolute inset-y-0 left-0 w-1 {{ $acento }}"></span>
    <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ $etiqueta }}</p>
    <p class="mt-2 font-display text-3xl font-extrabold {{ $valorColor }}">{{ number_format($valor) }}</p>
    @if ($ayuda)
        <p class="mt-1 text-xs text-muted">{{ $ayuda }}</p>
    @endif
</div>