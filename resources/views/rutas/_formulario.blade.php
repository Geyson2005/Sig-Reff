<div class="grid gap-5 sm:grid-cols-2">
    @isset($ruta)
        <div class="rounded-lg border border-line bg-cream px-4 py-3 text-sm sm:col-span-2">
            <p class="font-medium text-ink">
                Camión {{ $ruta->camion->placa }}@if ($ruta->camion->marca) · {{ $ruta->camion->marca }}@endif
            </p>
            <p class="mt-1 text-xs text-muted">
                Capacidad: {{ number_format((float) $ruta->camion->peso_maximo_kg, 2) }} kg · {{ number_format((float) $ruta->camion->volumen_maximo_m3, 3) }} m³.
                El camión no se puede cambiar una vez creada la ruta: para usar otro, cancela esta ruta y crea una nueva.
            </p>
        </div>
    @else
        <x-ui.campo etiqueta="Camión" nombre="camion_id" :obligatorio="true" >
            <select id="camion_id" name="camion_id" required @class(['brand-input', 'is-invalid' => $errors->has('camion_id')])>
                <option value="">Selecciona un camión</option>
                @foreach ($camiones as $camion)
                    <option value="{{ $camion->id }}" data-driver="{{ $camion->chofer_predeterminado_id }}"
                            @selected((string) old('camion_id') === (string) $camion->id)>
                        {{ $camion->placa }}{{ $camion->marca ? ' · ' . $camion->marca : '' }}
                        — {{ number_format((float) $camion->peso_maximo_kg, 2) }} kg / {{ number_format((float) $camion->volumen_maximo_m3, 3) }} m³
                    </option>
                @endforeach
            </select>
        </x-ui.campo>
    @endisset

    <x-ui.campo etiqueta="Chofer" nombre="chofer_id" >
        <select id="chofer_id" name="chofer_id" @class(['brand-input', 'is-invalid' => $errors->has('chofer_id')])>
            <option value="">Sin chofer asignado</option>
            @foreach ($choferes as $chofer)
                <option value="{{ $chofer->id }}" @selected((string) old('chofer_id', $ruta->chofer_id ?? '') === (string) $chofer->id)>
                    {{ $chofer->nombre }}{{ isset($chofer->esta_activo) && ! $chofer->esta_activo ? ' (inactivo)' : '' }}
                </option>
            @endforeach
        </select>
    </x-ui.campo>

    <x-ui.campo etiqueta="Fecha de la ruta" nombre="fecha_ruta" :obligatorio="true">
        <input id="fecha_ruta" name="fecha_ruta" type="date" required min="{{ today()->toDateString() }}"
            value="{{ old('fecha_ruta', isset($ruta) ? $ruta->fecha_ruta->toDateString() : today()->toDateString()) }}"
            @class(['brand-input', 'is-invalid' => $errors->has('fecha_ruta')])>
    </x-ui.campo>
</div>