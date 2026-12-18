<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="Placa" nombre="placa" :obligatorio="true">
        <input id="placa" name="placa" type="text" required maxlength="15"
                value="{{ old('placa', $camion->placa ?? '') }}" 
                class="brand-input uppercase {{ $errors->has('placa') ? 'is-invalid' : '' }}">
    </x-ui.campo>

    <x-ui.campo etiqueta="Marca" nombre="marca">
        <input id="marca" name="marca" type="text" maxlength="50"
                value="{{ old('marca', $camion->marca ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('marca')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Capacidad máxima de peso (kg)" nombre="peso_maximo_kg" :obligatorio="true">
        <input id="peso_maximo_kg" name="peso_maximo_kg" type="text" inputmode="decimal" required
                value="{{ old('peso_maximo_kg', $camion->peso_maximo_kg ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('peso_maximo_kg')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Capacidad máxima de volumen (m³)" nombre="volumen_maximo_m3" :obligatorio="true">
        <input id="volumen_maximo_m3" name="volumen_maximo_m3" type="text" inputmode="decimal" required
                value="{{ old('volumen_maximo_m3', $camion->volumen_maximo_m3 ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('volumen_maximo_m3')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Chofer por defecto" nombre="chofer_predeterminado_id">
        <select id="chofer_predeterminado_id" name="chofer_predeterminado_id"
                @class(['brand-input', 'is-invalid' => $errors->has('chofer_predeterminado_id')])>
            <option value="">Sin chofer asignado</option>
            @foreach ($choferes as $chofer)
                <option value="{{ $chofer->id }}"
                        @selected((string) old('chofer_predeterminado_id', $camion->chofer_predeterminado_id ?? '') === (string) $chofer->id)>
                    {{ $chofer->nombre }}{{ $chofer->esta_activo ? '' : ' (inactivo)' }}
                </option>
            @endforeach
        </select>
    </x-ui.campo>

    @if (($camion->estado ?? null) === 'en_ruta')
        <div class="rounded-lg border border-line bg-cream px-4 py-3 text-sm">
            <p class="font-medium text-ink">Estado: En ruta</p>
            <p class="mt-1 text-xs text-muted">Este camión tiene una ruta en curso. Su estado lo gestiona el sistema y no puede cambiarse manualmente.</p>
        </div>
    @else
        <x-ui.campo etiqueta="Estado" nombre="estado">
            <select id="estado" name="estado" @class(['brand-input', 'is-invalid' => $errors->has('estado')])>
                <option value="disponible" @selected(old('estado', $camion->estado ?? 'disponible') === 'disponible')>Disponible</option>
                <option value="mantenimiento" @selected(old('estado', $camion->estado ?? 'disponible') === 'mantenimiento')>En mantenimiento</option>
            </select>
        </x-ui.campo>
    @endif
</div>