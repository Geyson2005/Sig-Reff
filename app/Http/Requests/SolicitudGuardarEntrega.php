<?php

namespace App\Http\Requests;

use App\Services\ServicioEntrega;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudGuardarEntrega extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso ya está restringido por el middleware de rol.
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('lineas'))) {
            $decodificado = json_decode($this->input('lineas'), true);

            $this->merge(['lineas' => is_array($decodificado) ? $decodificado : []]);
        }
    }

    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'pedido_ruta_id' => ['required', 'integer'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.detalle_id' => ['required', 'integer'],
            'lineas.*.entregado' => ['required', 'integer', 'min:0', 'max:1000000'],
            'motivo' => ['nullable', Rule::in(array_keys(ServicioEntrega::MOTIVOS))],
            'notas' => ['nullable', 'string', 'max:500'],
            'latitud_gps' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud_gps' => ['nullable', 'numeric', 'between:-180,180'],
            'precision_gps_m' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'entregado_en' => ['required', 'date'],
            'capturado_en' => ['nullable', 'date'],
            'foto' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
        ];
    }

    public function messages(): array
    {
        return [
            'uuid.required' => 'Falta el identificador del envío.',
            'uuid.uuid' => 'El identificador del envío no es válido.',
            'pedido_ruta_id.required' => 'Falta indicar la parada.',
            'lineas.required' => 'Faltan las cantidades entregadas.',
            'lineas.min' => 'Faltan las cantidades entregadas.',
            'lineas.*.entregado.required' => 'Indica la cantidad entregada de cada producto.',
            'lineas.*.entregado.integer' => 'Las cantidades deben ser números enteros.',
            'lineas.*.entregado.min' => 'Las cantidades no pueden ser negativas.',
            'motivo.in' => 'El motivo del rechazo no es válido.',
            'notas.max' => 'Las notas no pueden superar los 500 caracteres.',
            'latitud_gps.between' => 'La latitud no es válida.',
            'longitud_gps.between' => 'La longitud no es válida.',
            'entregado_en.required' => 'Falta la fecha y hora de la entrega.',
            'entregado_en.date' => 'La fecha y hora de la entrega no son válidas.',
            'foto.required' => 'La foto de la guía es obligatoria para registrar la entrega.',
            'foto.file' => 'La foto de la guía no se recibió correctamente.',
            'foto.mimetypes' => 'La foto debe ser una imagen JPG, PNG o WEBP.',
            'foto.max' => 'La foto supera el tamaño permitido (6 MB).',
        ];
    }
}