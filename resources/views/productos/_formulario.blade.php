@isset($producto)
    <div class="rounded-lg border border-line bg-cream px-4 py-3">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Inventario (solo lectura)</p>
        <dl class="mt-2 grid grid-cols-3 gap-3 text-sm">
            <div>
                <dt class="text-muted">Stock físico</dt>
                <dd class="font-display font-bold text-ink">{{ number_format($producto->existencias_actuales) }}</dd>
            </div>
            <div>
                <dt class="text-muted">Comprometido</dt>
                <dd class="font-display font-bold text-ink">{{ number_format($producto->existencias_comprometidas) }}</dd>
            </div>
            <div>
                <dt class="text-muted">Disponible</dt>
                <dd class="font-display font-bold text-forest">{{ number_format($producto->existencias_disponibles) }}</dd>
            </div>
        </dl>
        <p class="mt-2 text-xs text-muted">
            El stock físico se modifica únicamente desde el módulo de Importaciones, para conservar la trazabilidad.
        </p>
    </div>
@else
    <div class="rounded-lg border border-line bg-cream px-4 py-3 text-xs text-muted">
        El producto se crea con stock inicial 0. Las unidades se suman al registrar una importación.
    </div>
@endisset

<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="SKU" nombre="sku" :obligatorio="true" >
        <input id="sku" name="sku" type="text" required maxlength="40"
                value="{{ old('sku', $producto->sku ?? '') }}" 
                class="brand-input uppercase {{ $errors->has('sku') ? 'is-invalid' : '' }}">
    </x-ui.campo>

    <x-ui.campo etiqueta="Nombre" nombre="nombre" :obligatorio="true">
        <input id="nombre" name="nombre" type="text" required maxlength="200"
                value="{{ old('nombre', $producto->nombre ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('nombre')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Categoría" nombre="categoria_id" :obligatorio="true" >
        <select id="categoria_id" name="categoria_id" required
                @class(['brand-input', 'is-invalid' => $errors->has('categoria_id')])>
            <option value="">Selecciona una categoría</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}"
                        @selected((string) old('categoria_id', $producto->categoria_id ?? '') === (string) $categoria->id)>
                    {{ $categoria->nombre }}{{ $categoria->esta_activo ? '' : ' (inactiva)' }}
                </option>
            @endforeach
        </select>
    </x-ui.campo>

    <x-ui.campo etiqueta="Unidad de medida" nombre="unidad_id" :obligatorio="true">
        <select id="unidad_id" name="unidad_id" required
                @class(['brand-input', 'is-invalid' => $errors->has('unidad_id')])>
            <option value="">Selecciona una unidad</option>
            @foreach ($unidades as $unidad)
                <option value="{{ $unidad->id }}"
                        @selected((string) old('unidad_id', $producto->unidad_id ?? '') === (string) $unidad->id)>
                    {{ $unidad->nombre }} ({{ $unidad->abreviatura }})
                </option>
            @endforeach
        </select>
    </x-ui.campo>

    <x-ui.campo etiqueta="Peso unitario (kg)" nombre="peso_unitario_kg" :obligatorio="true" >
        <input id="peso_unitario_kg" name="peso_unitario_kg" type="text" inputmode="decimal" required
                value="{{ old('peso_unitario_kg', $producto->peso_unitario_kg ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('peso_unitario_kg')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Volumen unitario (m³)" nombre="volumen_unitario_m3" :obligatorio="true">
        <input id="volumen_unitario_m3" name="volumen_unitario_m3" type="text" inputmode="decimal" required
                value="{{ old('volumen_unitario_m3', $producto->volumen_unitario_m3 ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('volumen_unitario_m3')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Stock mínimo" nombre="existencias_minimas" :obligatorio="true" >
        <input id="existencias_minimas" name="existencias_minimas" type="number" min="0" step="1" required
                value="{{ old('existencias_minimas', $producto->existencias_minimas ?? 0) }}"
                @class(['brand-input', 'is-invalid' => $errors->has('existencias_minimas')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Descripción" nombre="descripcion" ayuda="Opcional." class="sm:col-span-2">
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="1000"
                @class(['brand-input', 'is-invalid' => $errors->has('descripcion')])>{{ old('descripcion', $producto->descripcion ?? '') }}</textarea>
    </x-ui.campo>
</div>