<x-ui.campo etiqueta="Nombre" nombre="nombre" :obligatorio="true">
    <input id="nombre" name="nombre" type="text" required maxlength="100"
        value="{{ old('nombre', $categoria->nombre ?? '') }}" 
        @class(['brand-input', 'is-invalid' => $errors->has('nombre')])>
</x-ui.campo>

<x-ui.campo etiqueta="Descripción" nombre="descripcion">
    <textarea id="descripcion" name="descripcion" rows="3" maxlength="255"
            @class(['brand-input', 'is-invalid' => $errors->has('descripcion')])>{{ old('descripcion', $categoria->descripcion ?? '') }}</textarea>
</x-ui.campo>