<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudCliente extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:200'],
            'ruc' => [
                'nullable',
                'digits:11',
                Rule::unique('clientes', 'ruc')->ignore($this->route('cliente')),
            ],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'numero_whatsapp' => ['nullable', 'regex:/^\+?[0-9]{8,15}$/'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitud'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitud'],
        ];
    }

    public function messages(): array
    {
        return [
            'razon_social.required' => 'La razón social es obligatoria.',
            'razon_social.max' => 'La razón social no puede superar los 200 caracteres.',
            'ruc.digits' => 'El RUC debe tener exactamente 11 dígitos numéricos.',
            'ruc.unique' => 'Ya existe un cliente registrado con ese RUC.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
            'numero_whatsapp.regex' => 'El WhatsApp debe contener solo números, con prefijo opcional (ej. +51987111222).',
            'latitud.numeric' => 'La latitud debe ser un número decimal (ej. -5.1945).',
            'latitud.between' => 'La latitud debe estar entre -90 y 90.',
            'latitud.required_with' => 'Si ingresas la longitud, también debes ingresar la latitud.',
            'longitud.numeric' => 'La longitud debe ser un número decimal (ej. -80.6328).',
            'longitud.between' => 'La longitud debe estar entre -180 y 180.',
            'longitud.required_with' => 'Si ingresas la latitud, también debes ingresar la longitud.',
        ];
    }
}