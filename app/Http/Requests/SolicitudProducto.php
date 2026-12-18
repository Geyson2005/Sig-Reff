<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudProducto extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    
    protected function prepareForValidation(): void
    {
        $combinar = [];

        if (is_string($this->input('sku'))) {
            $combinar['sku'] = mb_strtoupper(trim($this->input('sku')));
        }

        foreach (['peso_unitario_kg', 'volumen_unitario_m3'] as $campo) {
            if (is_string($this->input($campo))) {
                $combinar[$campo] = str_replace(',', '.', trim($this->input($campo)));
            }
        }

        $this->merge($combinar);
    }

    
    public function rules(): array
    {
        $producto = $this->route('producto');
        $categoriaActualId = $producto?->categoria_id;

        return [
            'sku' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9][A-Z0-9._-]*$/',
                Rule::unique('productos', 'sku')->ignore($producto),
            ],
            'nombre' => ['required', 'string', 'max:200'],
            // Solo categorías activas
            'categoria_id' => [
                'required',
                Rule::exists('categorias', 'id')->where(function ($consulta) use ($categoriaActualId) {
                    $consulta->where(function ($interna) use ($categoriaActualId) {
                        $interna->where('esta_activo', true);
                        if ($categoriaActualId !== null) {
                            $interna->orWhere('id', $categoriaActualId);
                        }
                    });
                }),
            ],
            'unidad_id' => ['required', Rule::exists('unidades', 'id')],
            'peso_unitario_kg' => ['required', 'numeric', 'gt:0', 'max:99999.999'],
            'volumen_unitario_m3' => ['required', 'numeric', 'gt:0', 'max:9999.9999'],
            'existencias_minimas' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'El SKU es obligatorio.',
            'sku.max' => 'El SKU no puede superar los 40 caracteres.',
            'sku.regex' => 'El SKU solo puede contener letras, números, puntos, guiones y guion bajo.',
            'sku.unique' => 'Ya existe un producto con ese SKU.',
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 200 caracteres.',
            'categoria_id.required' => 'Selecciona una categoría.',
            'categoria_id.exists' => 'Selecciona una categoría activa válida.',
            'unidad_id.required' => 'Selecciona una unidad de medida.',
            'unidad_id.exists' => 'La unidad de medida seleccionada no es válida.',
            'peso_unitario_kg.required' => 'El peso unitario es obligatorio.',
            'peso_unitario_kg.numeric' => 'El peso unitario debe ser un número (ej. 4.5).',
            'peso_unitario_kg.gt' => 'El peso unitario debe ser mayor a 0.',
            'peso_unitario_kg.max' => 'El peso unitario no puede superar 99,999.999 kg.',
            'volumen_unitario_m3.required' => 'El volumen unitario es obligatorio.',
            'volumen_unitario_m3.numeric' => 'El volumen unitario debe ser un número (ej. 0.012).',
            'volumen_unitario_m3.gt' => 'El volumen unitario debe ser mayor a 0.',
            'volumen_unitario_m3.max' => 'El volumen unitario no puede superar 9,999.9999 m³.',
            'existencias_minimas.required' => 'El stock mínimo es obligatorio (usa 0 si no aplica).',
            'existencias_minimas.integer' => 'El stock mínimo debe ser un número entero.',
            'existencias_minimas.min' => 'El stock mínimo no puede ser negativo.',
            'existencias_minimas.max' => 'El stock mínimo excede el valor permitido.',
            'descripcion.max' => 'La descripción no puede superar los 1000 caracteres.',
        ];
    }
}