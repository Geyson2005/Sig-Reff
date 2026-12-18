<?php

namespace App\Http\Requests;

use App\Models\Producto;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudPedido extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    
    public function rules(): array
    {
        $reglas = [
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.producto_id' => [
                'required',
                'distinct',
                Rule::exists('productos', 'id')->where('esta_activo', true),
            ],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];

        if ($this->isMethod('POST')) {
            $reglas['cliente_id'] = ['required', Rule::exists('clientes', 'id')->where('esta_activo', true)];
            $reglas['notas'] = ['nullable', 'string', 'max:1000'];
        }

        return $reglas;
    }

    // Al registrar un pedido manual se avisa si algún producto no tiene stock disponible.

    public function withValidator(Validator $validador): void
    {
        if (! $this->isMethod('POST')) {
            return;
        }

        $validador->after(function (Validator $validador) {
            $lineas = $this->input('detalles');

            if (! is_array($lineas)) {
                return;
            }

            $ids = collect($lineas)->pluck('producto_id')->filter()->unique()->all();
            $productos = Producto::query()->whereIn('id', $ids)->get()->keyBy('id');

            foreach ($lineas as $indice => $linea) {
                if (! is_array($linea)
                    || $validador->errors()->has("detalles.$indice.producto_id")
                    || $validador->errors()->has("detalles.$indice.cantidad")) {
                    continue;
                }

                $producto = $productos->get((int) ($linea['producto_id'] ?? 0));

                if ($producto === null) {
                    continue;
                }

                if ((int) $linea['cantidad'] > $producto->existencias_disponibles) {
                    $validador->errors()->add(
                        "detalles.$indice.cantidad",
                        sprintf(
                            'Stock insuficiente: solo hay %s disponible(s) de «%s».',
                            number_format($producto->existencias_disponibles),
                            $producto->nombre
                        )
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Selecciona un cliente.',
            'cliente_id.exists' => 'Selecciona un cliente activo válido.',
            'notas.max' => 'Las notas no pueden superar los 1000 caracteres.',
            'detalles.required' => 'Agrega al menos un producto al pedido.',
            'detalles.min' => 'Agrega al menos un producto al pedido.',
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