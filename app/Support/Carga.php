<?php

namespace App\Support;

final class Carga
{

    public const ESCALA_PESO = 1000;

    public const ESCALA_VOLUMEN = 10000;

    public static function unidadesPeso(string|int|float|null $kilogramos): int
    {
      return self::convertirUnidades($kilogramos, self::ESCALA_PESO);
    }

    public static function unidadesVolumen(string|int|float|null $metrosCubicos): int
    {
      return self::convertirUnidades($metrosCubicos, self::ESCALA_VOLUMEN);
    }

    public static function pesoKg(int $unidades): float
    {
      return round($unidades / self::ESCALA_PESO, 3);
    }

    public static function volumenM3(int $unidades): float
    {
      return round($unidades / self::ESCALA_VOLUMEN, 4);
    }

    private static function convertirUnidades(string|int|float|null $valor, int $escala): int
    {
      if ($valor === null || $valor === '' || !is_numeric($valor)) {
        return 0;
      }

      $numero = (float) $valor;

      if (! is_finite($numero) || $numero <= 0) {
        return 0;
      }

      return (int) round($numero * $escala);
    }

    public static function formatear(float $valor, int $maximoDecimales = 3): string
    {
      $texto = number_format($valor, $maximoDecimales, '.', ',');

      return str_contains($texto, '.') ? rtrim(rtrim($texto, '0'), '.') : $texto;
    }
}