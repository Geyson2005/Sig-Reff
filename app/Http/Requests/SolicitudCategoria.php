<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class SolicitudCategoria extends FormRequest
{
    public function authorize(): bool
    {

      return true;
      
    }

    public function rules(): array
    {

        return [
          'nombre' => [
            'required',
            'string',
            'max:100',
            Rule::unique('categorias', 'nombre')->ignore($this->route('categoria')),
          ],
          'descripcion' => ['nullable', 'string', 'max:255'],
        ];

    }

    public function messages(): array
    {

        return [
          'nombre.required' => 'El nombre de la categoría es obligatorio.',
          'nombre.max'      => 'El nombre no puede superar los 100 caracteres.',
          'nombre.unique'   => 'Ya existe una categoría con ese nombre.',
          'descripcion.max'      => 'La descripción no puede superar los 255 caracteres.',
        ];

    }
}