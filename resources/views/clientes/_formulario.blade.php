<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="Razón social" nombre="razon_social" :obligatorio="true" class="sm:col-span-2">
        <input id="razon_social" name="razon_social" type="text" required maxlength="200"
                value="{{ old('razon_social', $cliente->razon_social ?? '') }}"
                
                @class(['brand-input', 'is-invalid' => $errors->has('razon_social')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="RUC" nombre="ruc" >
        <input id="ruc" name="ruc" type="text" inputmode="numeric" maxlength="11"
                value="{{ old('ruc', $cliente->ruc ?? '') }}"
                @class(['brand-input', 'is-invalid' => $errors->has('ruc')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Teléfono" nombre="telefono">
        <input id="telefono" name="telefono" type="text" maxlength="20"
                value="{{ old('telefono', $cliente->telefono ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('telefono')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="WhatsApp" nombre="numero_whatsapp" ayuda="Permite vincular los pedidos recibidos por WhatsApp.">
        <input id="numero_whatsapp" name="numero_whatsapp" type="text" inputmode="tel" maxlength="16"
                value="{{ old('numero_whatsapp', $cliente->numero_whatsapp ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('numero_whatsapp')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Dirección" nombre="direccion">
        <input id="direccion" name="direccion" type="text" maxlength="255"
                value="{{ old('direccion', $cliente->direccion ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('direccion')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Latitud" nombre="latitud" >
        <input id="latitud" name="latitud" type="text" inputmode="decimal"
                value="{{ old('latitud', $cliente->latitud ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('latitud')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Longitud" nombre="longitud">
        <input id="longitud" name="longitud" type="text" inputmode="decimal"
                value="{{ old('longitud', $cliente->longitud ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('longitud')])>
    </x-ui.campo>
</div>