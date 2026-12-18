<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudRuta extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso ya está restringido por el middleware de rol.
    }

    public function rules(): array
    {
        $ruta = $this->route('ruta');
        $choferActual = $ruta?->chofer_id;

        $reglas = [
            // Solo choferes activos; al editar se tolera el actual aunque se haya desactivado.
            'chofer_id' => [
                'nullable',
                Rule::exists('usuarios', 'id')->where(function ($consulta) use ($choferActual) {
                    $consulta->where('rol', 'chofer')->where(function ($interna) use ($choferActual) {
                        $interna->where('esta_activo', true);
                        if ($choferActual !== null) {
                            $interna->orWhere('id', $choferActual);
                        }
                    });
                }),
            ],
            'fecha_ruta' => ['required', 'date', 'after_or_equal:today'],
        ];

        if ($ruta === null) {
            $reglas['camion_id'] = [
                'required',
                Rule::exists('camiones', 'id')->where(fn ($consulta) => $consulta->where('estado', '!=', 'mantenimiento')),
            ];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'camion_id.required' => 'Selecciona un camión.',
            'camion_id.exists' => 'Selecciona un camión disponible (no en mantenimiento).',
            'chofer_id.exists' => 'Selecciona un chofer activo válido.',
            'fecha_ruta.required' => 'La fecha de la ruta es obligatoria.',
            'fecha_ruta.date' => 'Ingresa una fecha válida.',
            'fecha_ruta.after_or_equal' => 'La fecha de la ruta no puede ser anterior a hoy.',
        ];
    }
}