<?php

namespace App\Support;

final class ComprobacionCapacidad
{
    private function __construct(
      public readonly int $utilizadoPeso,
      public readonly int $agregarPeso,
      public readonly int $pesoMaximo,
      public readonly int $utilizadoVolumen,
      public readonly int $agregarVolumen,
      public readonly int $volumenMaximo
    ){
    }

    public static function evaluar(
        int $utilizadoPeso,
        int $utilizadoVolumen,
        int $agregarPeso,
        int $agregarVolumen,
        int $pesoMaximo,
        int $volumenMaximo
    ): self {
        return new self($utilizadoPeso, $agregarPeso, $pesoMaximo, $utilizadoVolumen, $agregarVolumen, $volumenMaximo);
    }

    public function excedePeso(): bool
    {
        return $this->utilizadoPeso + $this->agregarPeso > $this->pesoMaximo;
    }

    public function excedeVolumen(): bool
    {
        return $this->utilizadoVolumen + $this->agregarVolumen > $this->volumenMaximo;
    }

    public function cabe(): bool
    {
        return ! $this->excedePeso() && ! $this->excedeVolumen();
    }

    public function excesoPeso(): int
    {
        return max(0, $this->utilizadoPeso + $this->agregarPeso - $this->pesoMaximo);
    }

    public function excesoVolumen(): int
    {
        return max(0, $this->utilizadoVolumen + $this->agregarVolumen - $this->volumenMaximo);
    }

    public static function porcentaje(int $utilizado, int $maximo): float
    {
        if ($maximo <= 0) {
            return $utilizado > 0 ? 100.0 : 0.0;
        }

        return round($utilizado / $maximo * 100, 1);
    }

    public function describir(string $pedidoCodigo, string $rutaCodigo, string $placa): string
    {
        $partes = [];

        if ($this->excedePeso()) {
            $partes[] = sprintf(
                'el peso máximo del camión %s (la carga pasaría a %s kg y el límite es %s kg; sobran %s kg)',
                $placa,
                Carga::formatear(Carga::pesoKg($this->utilizadoPeso + $this->agregarPeso)),
                Carga::formatear(Carga::pesoKg($this->pesoMaximo)),
                Carga::formatear(Carga::pesoKg($this->excesoPeso()))
            );
        }

        if ($this->excedeVolumen()) {
            $partes[] = sprintf(
                'el volumen máximo del camión %s (la carga pasaría a %s m³ y el límite es %s m³; sobran %s m³)',
                $placa,
                Carga::formatear(Carga::volumenM3($this->utilizadoVolumen + $this->agregarVolumen), 4),
                Carga::formatear(Carga::volumenM3($this->volumenMaximo), 4),
                Carga::formatear(Carga::volumenM3($this->excesoVolumen()), 4)
            );
        }

        if ($partes === []) {
            return sprintf('El pedido %s cabe en la ruta %s.', $pedidoCodigo, $rutaCodigo);
        }

        return sprintf(
            'No se puede asignar el pedido %s a la ruta %s: excede %s.',
            $pedidoCodigo,
            $rutaCodigo,
            implode(' y excede ', $partes)
        );
    }
}