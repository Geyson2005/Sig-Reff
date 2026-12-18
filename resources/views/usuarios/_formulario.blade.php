<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.campo etiqueta="Nombre completo" nombre="nombre" :obligatorio="true">
        <input id="nombre" name="nombre" type="text" required maxlength="150"
                value="{{ old('nombre', $usuario->nombre ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('nombre')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Correo electrónico" nombre="email" :obligatorio="true">
        <input id="email" name="email" type="email" required maxlength="150" autocomplete="off"
                value="{{ old('email', $usuario->email ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('email')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Rol" nombre="rol" :obligatorio="true">
        <select id="rol" name="rol" required @class(['brand-input', 'is-invalid' => $errors->has('rol')])>
            <option value="">Selecciona un rol</option>
            <option value="encargado" @selected(old('rol', $usuario->rol ?? '') === 'encargado')>Encargado</option>
            <option value="chofer" @selected(old('rol', $usuario->rol ?? '') === 'chofer')>Chofer</option>
        </select>
    </x-ui.campo>

    <x-ui.campo etiqueta="Teléfono" nombre="telefono" ayuda="Opcional.">
        <input id="telefono" name="telefono" type="text" maxlength="20"
                value="{{ old('telefono', $usuario->telefono ?? '') }}" 
                @class(['brand-input', 'is-invalid' => $errors->has('telefono')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="{{ isset($usuario) ? 'Nueva contraseña' : 'Contraseña' }}" nombre="password"
                :obligatorio="! isset($usuario)"
                ayuda="{{ isset($usuario) ? 'Déjala en blanco para conservar la actual.' : 'Mínimo 8 caracteres, con letras y números.' }}">
        <input id="password" name="password" type="password" autocomplete="new-password"
                @required(! isset($usuario))
                @class(['brand-input', 'is-invalid' => $errors->has('password')])>
    </x-ui.campo>

    <x-ui.campo etiqueta="Confirmar contraseña" nombre="password_confirmation" :obligatorio="! isset($usuario)">
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                @required(! isset($usuario))
                class="brand-input">
    </x-ui.campo>
</div>