@props(['etiqueta', 'porcentaje', 'utilizado' => '', 'maximo' => '', 'unidad' => '', 'compacto' => false])

@php
    $porcentaje = (float) $porcentaje;
    $ancho = max(0, min(100, $porcentaje));
    $barra = $porcentaje > 100 ? 'bg-danger' : ($porcentaje >= 80 ? 'bg-amber-600' : 'bg-forest');
    $nota = $porcentaje > 100 ? 'Excedido' : ($porcentaje >= 100 ? 'Lleno' : null);
@endphp

<div {{ $attributes }}>
    @unless ($compacto)
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <p class="text-sm font-medium text-ink">{{ $etiqueta }}</p>
            <p class="text-sm text-muted">
                <span class="font-display font-bold text-ink">{{ $utilizado }}</span> / {{ $maximo }} {{ $unidad }}
                · {{ number_format($porcentaje, 1) }} %
                @if ($nota)
                    <span class="font-semibold {{ $porcentaje > 100 ? 'text-danger' : 'text-amber-700' }}">({{ $nota }})</span>
                @endif
            </p>
        </div>
    @endunless

    <div class="{{ $compacto ? '' : 'mt-2' }} h-3 w-full overflow-hidden rounded-full bg-forest-50"
        role="progressbar" aria-label="{{ $etiqueta }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($ancho) }}">
        <div class="h-full rounded-full {{ $barra }}" style="width: {{ $ancho }}%"></div>
    </div>

    @if ($compacto)
        <p class="mt-1 text-xs text-muted">{{ number_format($porcentaje, 1) }} %</p>
    @endif
</div>