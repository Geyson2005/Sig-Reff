<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudUnidad extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('abreviatura'))) {
            $this->merge([
                'abreviatura' => mb_strtoupper(trim($this->input('abreviatura'))),
            ]);
        }
    }

    public function rules(): array
    {
        $unidad = $this->route('unidad');

        return [
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('unidades', 'nombre')->ignore($unidad),
            ],
            'abreviatura' => [
                'required',
                'string',
                'max:10',
                Rule::unique('unidades', 'abreviatura')->ignore($unidad),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la unidad es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 50 caracteres.',
            'nombre.unique' => 'Ya existe una unidad con ese nombre.',
            'abreviatura.required' => 'La abreviatura es obligatoria.',
            'abreviatura.max' => 'La abreviatura no puede superar los 10 caracteres.',
            'abreviatura.unique' => 'Ya existe una unidad con esa abreviatura.',
        ];
    }
}