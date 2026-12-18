<div class="grid gap-3 sm:grid-cols-[1fr_9rem_auto] sm:items-start" data-row>
    <div>
        <select name="detalles[{{ $indice }}][producto_id]" required aria-label="Producto"
                @class(['brand-input', 'is-invalid' => $errors->has("detalles.$indice.producto_id")])>
            <option value="">Selecciona un producto</option>
            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}"
                        @selected((string) ($detalle['producto_id'] ?? '') === (string) $producto->id)>
                    {{ $producto->sku }} · {{ $producto->nombre }} ({{ $producto->unidad->abreviatura ?? '' }}) — stock: {{ number_format($producto->existencias_actuales) }}
                </option>
            @endforeach
        </select>
        @error("detalles.$indice.producto_id")
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <input type="number" name="detalles[{{ $indice }}][cantidad]" min="1" step="1" required
                value="{{ $detalle['cantidad'] ?? '' }}" placeholder="Cantidad" aria-label="Cantidad"
                @class(['brand-input', 'is-invalid' => $errors->has("detalles.$indice.cantidad")])>
        @error("detalles.$indice.cantidad")
            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
        @enderror
    </div>

    <button type="button" data-remove class="btn btn-danger-ghost !px-3 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Quitar producto">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
    </button>
</div>
