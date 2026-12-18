<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudUsuario extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        $reglasContrasena = ['min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'];

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($usuario)],
            'telefono' => ['nullable', 'string', 'max:20'],
            // El rol "gerencia" no se puede asignar desde este módulo (anti-escalamiento de privilegios).
            'rol' => ['required', Rule::in(['encargado', 'chofer'])],
            // Obligatoria al crear; al editar solo se cambia si se escribe una nueva.
            'password' => $usuario
                ? array_merge(['nullable'], $reglasContrasena)
                : array_merge(['required'], $reglasContrasena),
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.max' => 'El correo no puede superar los 150 caracteres.',
            'email.unique' => 'Ya existe una cuenta con ese correo electrónico.',
            'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
            'rol.required' => 'Selecciona un rol.',
            'rol.in' => 'Solo puedes asignar el rol Encargado o Chofer desde este módulo.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La contraseña debe incluir al menos una letra y un número.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ];
    }
}