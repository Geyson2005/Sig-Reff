<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudImportacion extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proveedor_id' => [
                'required',
                Rule::exists('proveedores', 'id')->where('esta_activo', true),
            ],
            'fecha_importacion' => ['required', 'date', 'before_or_equal:today'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.producto_id' => [
                'required',
                'distinct',
                Rule::exists('productos', 'id')->where('esta_activo', true),
            ],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'proveedor_id.required' => 'Selecciona un proveedor.',
            'proveedor_id.exists' => 'Selecciona un proveedor activo válido.',
            'fecha_importacion.required' => 'La fecha de ingreso es obligatoria.',
            'fecha_importacion.date' => 'Ingresa una fecha válida.',
            'fecha_importacion.before_or_equal' => 'La fecha de ingreso no puede ser futura.',
            'notas.max' => 'Las notas no pueden superar los 1000 caracteres.',
            'detalles.required' => 'Agrega al menos un producto a la importación.',
            'detalles.min' => 'Agrega al menos un producto a la importación.',
            'detalles.*.producto_id.required' => 'Selecciona un producto.',
            'detalles.*.producto_id.exists' => 'Selecciona un producto activo válido.',
            'detalles.*.producto_id.distinct' => 'Este producto está repetido: súmalo en una sola línea.',
            'detalles.*.cantidad.required' => 'Ingresa la cantidad.',
            'detalles.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser mayor a 0.',
            'detalles.*.cantidad.max' => 'La cantidad no puede superar 1,000,000 unidades por línea.',
        ];
    }
}