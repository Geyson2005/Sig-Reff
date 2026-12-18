@props([
    'textoAyuda' => 'Buscar...',
    'restablecerRuta',
    'crearRuta' => null,
    'crearEtiqueta' => 'Nuevo registro',
    'conEstado' => true,
    'estadoOpciones' => ['active' => 'Activos', 'inactive' => 'Inactivos'],
    'estadoTextoAyuda' => 'Todos los estados',
])

<div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <form method="GET" action="{{ route($restablecerRuta) }}" class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        <input type="search" name="busqueda" value="{{ request('busqueda') }}"
            placeholder="{{ $textoAyuda }}" aria-label="Buscar" class="brand-input sm:max-w-xs">

        @isset($filtros)
            {{ $filtros }}
        @endisset

        @if ($conEstado)
            <select name="estado" aria-label="Estado" class="brand-input sm:!w-48">
                <option value="">{{ $estadoTextoAyuda }}</option>
                @foreach ($estadoOpciones as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(request('estado') === (string) $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        @endif

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Buscar</button>
            <a href="{{ route($restablecerRuta) }}" class="btn btn-secondary">Limpiar</a>
        </div>
    </form>

    @if ($crearRuta)
        <a href="{{ route($crearRuta) }}" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ $crearEtiqueta }}
        </a>
    @endif
</div>