<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolicitudReprogramarPendientes extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso ya está restringido por el middleware de rol.
    }

    public function rules(): array
    {
        return [
            'saldos' => ['required', 'array', 'min:1', 'max:50'],
            'saldos.*' => ['integer', 'distinct', 'exists:pedidos_pendientes,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'saldos.required' => 'Selecciona al menos un saldo para reprogramar.',
            'saldos.min' => 'Selecciona al menos un saldo para reprogramar.',
            'saldos.max' => 'Puedes reprogramar hasta 50 saldos a la vez.',
            'saldos.*.exists' => 'Alguno de los saldos seleccionados no existe.',
            'saldos.*.distinct' => 'Hay un saldo repetido en la selección.',
        ];
    }
}
