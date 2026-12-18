@props(['resumen'])

@if (($resumen['lineas'] ?? 0) > 0)
    <a href="{{ route('liquidacion.index') }}"
       class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-amber-300 bg-amber-50 px-5 py-4 text-amber-800 hover:bg-amber-100">
        <span class="flex items-center gap-3">
            <svg class="h-6 w-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>
            </svg>
            <span>
                <span class="block font-semibold">{{ number_format($resumen['unidades']) }} unidad(es) devueltas esperan reingreso al almacén</span>
                
            </span>
        </span>
        <span class="text-sm font-semibold underline">Ver liquidación</span>
    </a>
@endif
