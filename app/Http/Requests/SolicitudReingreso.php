<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolicitudReingreso extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso ya está restringido por el middleware de rol.
    }

    public function rules(): array
    {
        return [
            'recibidas' => ['required', 'integer', 'min:0', 'max:1000000'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'recibidas.required' => 'Indica cuántas unidades ingresan al almacén.',
            'recibidas.integer' => 'La cantidad que ingresa debe ser un número entero.',
            'recibidas.min' => 'La cantidad que ingresa no puede ser negativa.',
            'recibidas.max' => 'La cantidad que ingresa es demasiado grande.',
            'nota.max' => 'La observación no puede superar los 255 caracteres.',
        ];
    }
}
