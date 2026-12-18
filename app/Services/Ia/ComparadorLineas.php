<?php

namespace App\Services\Ia;

class ComparadorLineas
{
    public const CANTIDAD_MAXIMA = 1000000;

    public function comparar(array $lineas, array $catalogo): array
    {
        $coincidencias = [];
        $sinCoincidencia = [];

        foreach ($lineas as $linea) {
            if (! is_array($linea)) {
                continue;
            }

            $texto = $this->limpiarTexto($linea['texto_original'] ?? '');
            $sku = strtoupper(trim((string) ($linea['sku'] ?? '')));
            $cantidad = $this->convertirCantidad($linea['cantidad'] ?? null);

            if ($texto === '' && $sku === '') {
                continue;
            }

            $productoId = $sku !== '' ? ($catalogo[$sku] ?? null) : null;

            if ($productoId === null || $cantidad === null) {
                $sinCoincidencia[] = ['text' => $texto !== '' ? $texto : $sku, 'cantidad' => $cantidad];

                continue;
            }

            if (isset($coincidencias[$productoId])) {
                if ($coincidencias[$productoId]['cantidad'] + $cantidad > self::CANTIDAD_MAXIMA) {
                    $sinCoincidencia[] = ['text' => $texto !== '' ? $texto : $sku, 'cantidad' => $cantidad];

                    continue;
                }

                $coincidencias[$productoId]['cantidad'] += $cantidad;
                $coincidencias[$productoId]['texto_original'] = mb_substr($coincidencias[$productoId]['texto_original'] . ' | ' . $texto, 0, 255);

                continue;
            }

            $coincidencias[$productoId] = [
                'producto_id' => (int) $productoId,
                'cantidad' => $cantidad,
                'texto_original' => $texto,
            ];
        }

        return ['coincidencias' => array_values($coincidencias), 'sin_coincidencia' => $sinCoincidencia];
    }

    private function limpiarTexto(mixed $valor): string
    {
        $texto = preg_replace('/\s+/u', ' ', (string) $valor) ?? '';

        return mb_substr(trim($texto), 0, 255);
    }

    private function convertirCantidad(mixed $valor): ?int
    {
        if (is_string($valor)) {
            $valor = trim($valor);

            if (! preg_match('/^\d{1,9}$/', $valor)) {
                return null;
            }

            $valor = (int) $valor;
        } elseif (is_float($valor)) {
            if (floor($valor) !== $valor) {
                return null;
            }

            $valor = (int) $valor;
        }

        if (! is_int($valor) || $valor < 1 || $valor > self::CANTIDAD_MAXIMA) {
            return null;
        }

        return $valor;
    }
}