<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudCamion extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $combinar = [];

        if (is_string($this->input('placa'))) {
            $combinar['placa'] = mb_strtoupper(trim($this->input('placa')));
        }

        foreach (['peso_maximo_kg', 'volumen_maximo_m3'] as $campo) {
            if (is_string($this->input($campo))) {
                $combinar[$campo] = str_replace(',', '.', trim($this->input($campo)));
            }
        }

        $this->merge($combinar);
    }

    public function rules(): array
    {
        $camion = $this->route('camion');
        $choferActualId = $camion?->chofer_predeterminado_id;

        return [
            'placa' => [
                'required',
                'string',
                'max:15',
                'regex:/^[A-Z0-9-]+$/',
                Rule::unique('camiones', 'placa')->ignore($camion),
            ],
            'marca' => ['nullable', 'string', 'max:50'],
            'peso_maximo_kg' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'volumen_maximo_m3' => ['required', 'numeric', 'gt:0', 'max:9999999.999'],
            // Solo choferes activos; al editar se tolera el chofer actual aunque se haya desactivado.
            'chofer_predeterminado_id' => [
                'nullable',
                Rule::exists('usuarios', 'id')->where(function ($consulta) use ($choferActualId) {
                    $consulta->where('rol', 'chofer')->where(function ($interna) use ($choferActualId) {
                        $interna->where('esta_activo', true);
                        if ($choferActualId !== null) {
                            $interna->orWhere('id', $choferActualId);
                        }
                    });
                }),
            ],
            // "En ruta" lo gestiona el sistema; el formulario solo permite estos dos valores.
            'estado' => ['sometimes', Rule::in(['disponible', 'mantenimiento'])],
        ];
    }

    public function messages(): array
    {
        return [
            'placa.required' => 'La placa es obligatoria.',
            'placa.max' => 'La placa no puede superar los 15 caracteres.',
            'placa.regex' => 'La placa solo puede contener letras, números y guiones.',
            'placa.unique' => 'Ya existe un camión registrado con esa placa.',
            'marca.max' => 'La marca no puede superar los 50 caracteres.',
            'peso_maximo_kg.required' => 'La capacidad de peso es obligatoria.',
            'peso_maximo_kg.numeric' => 'La capacidad de peso debe ser un número (ej. 12000).',
            'peso_maximo_kg.gt' => 'La capacidad de peso debe ser mayor a 0.',
            'peso_maximo_kg.max' => 'La capacidad de peso excede el valor permitido.',
            'volumen_maximo_m3.required' => 'La capacidad de volumen es obligatoria.',
            'volumen_maximo_m3.numeric' => 'La capacidad de volumen debe ser un número (ej. 35.5).',
            'volumen_maximo_m3.gt' => 'La capacidad de volumen debe ser mayor a 0.',
            'volumen_maximo_m3.max' => 'La capacidad de volumen excede el valor permitido.',
            'chofer_predeterminado_id.exists' => 'Selecciona un chofer activo válido.',
            'estado.in' => 'El estado debe ser Disponible o En mantenimiento.',
        ];
    }
}