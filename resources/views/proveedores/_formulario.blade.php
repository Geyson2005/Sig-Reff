<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="Razón social" nombre="razon_social" :obligatorio="true" class="sm:col-span-2">
        <input id="razon_social" name="razon_social" type="text" required maxlength="200"
                value="{{ old('razon_social', $proveedor->razon_social ?? '') }}"
                @class(['brand-input', 'is-invalid' => $errors->has('razon_social')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="RUC" nombre="ruc" >
        <input id="ruc" name="ruc" type="text" inputmode="numeric" maxlength="11"
                value="{{ old('ruc', $proveedor->ruc ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('ruc')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Nombre de contacto" nombre="nombre_contacto" ayuda="Opcional.">
        <input id="nombre_contacto" name="nombre_contacto" type="text" maxlength="150"
                value="{{ old('nombre_contacto', $proveedor->nombre_contacto ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('nombre_contacto')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Teléfono" nombre="telefono">
        <input id="telefono" name="telefono" type="text" maxlength="20"
                value="{{ old('telefono', $proveedor->telefono ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('telefono')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Dirección" nombre="direccion">
        <input id="direccion" name="direccion" type="text" maxlength="255"
                value="{{ old('direccion', $proveedor->direccion ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('direccion')])>
    </x-ui.campo>
</div>