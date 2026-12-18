<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="Nombre" nombre="nombre" :obligatorio="true">
        <input id="nombre" name="nombre" type="text" required maxlength="50"
            value="{{ old('nombre', $unidad->nombre ?? '') }}" 
            @class(['brand-input', 'is-invalid' => $errors->has('nombre')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Abreviatura" nombre="abreviatura" :obligatorio="true" >
        <input id="abreviatura" name="abreviatura" type="text" required maxlength="10"
            value="{{ old('abreviatura', $unidad->abreviatura ?? '') }}" 
            class="brand-input uppercase {{ $errors->has('abreviatura') ? 'is-invalid' : '' }}">
    </x-ui.campo>
</div>