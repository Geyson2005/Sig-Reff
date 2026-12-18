<?php

namespace App\Services;

use App\Models\Importacion;
use App\Models\DetalleImportacion;
use App\Models\Producto;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

class ServicioImportacion
{
    
    private const EXISTENCIAS_MAXIMAS = 4_294_967_295;

    

    public function registrar(array $datos, Usuario $usuario): Importacion
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $importacion = Importacion::create([
                'codigo' => $this->siguienteCodigo(),
                'usuario_id' => $usuario->id,
                'proveedor_id' => $datos['proveedor_id'],
                'fecha_importacion' => $datos['fecha_importacion'],
                'estado' => 'registrado',
                'notas' => $datos['notas'] ?? null,
            ]);

            
            $lineas = collect($datos['detalles'])
                ->sortBy(fn (array $linea) => (int) $linea['producto_id'])
                ->values();

            $totalUnidades = 0;

            foreach ($lineas as $linea) {
                $cantidad = (int) $linea['cantidad'];

                $producto = Producto::query()
                    ->whereKey((int) $linea['producto_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $existenciasNuevas = $producto->existencias_actuales + $cantidad;

                if ($existenciasNuevas > self::EXISTENCIAS_MAXIMAS) {
                    throw new DomainException(
                        "No se puede registrar la importación: el stock de «{$producto->nombre}» "
                        . 'superaría el máximo permitido (' . number_format(self::EXISTENCIAS_MAXIMAS) . ' unidades).'
                    );
                }

                DetalleImportacion::create([
                    'importacion_id' => $importacion->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                ]);

                
                $producto->existencias_actuales = $existenciasNuevas;
                $producto->save();

                $totalUnidades += $cantidad;
            }

            ServicioRegistroAuditoria::registrar(
                accion: 'importacion_registrada',
                tipoModelo: 'Importacion',
                modeloId: $importacion->id,
                campoModificado: 'detalles',
                valorNuevo: sprintf('%s: %d producto(s), %d unidad(es)', $importacion->codigo, $lineas->count(), $totalUnidades)
            );

            return $importacion;
        });
    }

    
    private function siguienteCodigo(): string
    {
        $prefijo = 'IMP-' . now()->format('Y') . '-';

        $ultimoCodigo = Importacion::query()
            ->where('codigo', 'like', $prefijo . '%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('codigo');

        $siguiente = $ultimoCodigo ? ((int) substr($ultimoCodigo, strlen($prefijo))) + 1 : 1;

        return $prefijo . str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }
}