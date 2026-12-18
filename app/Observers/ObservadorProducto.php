<?php

namespace App\Observers;

use App\Models\Producto;
use App\Services\ServicioRegistroAuditoria;

class ObservadorProducto
{
    private const CAMPOS_AUDITABLES = [
        'existencias_actuales',
        'existencias_comprometidas',
        'existencias_minimas',
    ];

    public function updated(Producto $producto): void
    {
        $camposModificados = array_intersect(
            array_keys($producto->getChanges()),
            self::CAMPOS_AUDITABLES
        );

        if (empty($camposModificados)) {
            return;
        }

        ServicioRegistroAuditoria::registrarCambios(
            tipoModelo: 'Producto',
            modeloId: $producto->id,
            camposModificados: $camposModificados,
            valoresOriginales: $producto->getOriginal(),
            valoresNuevos: $producto->getAttributes(),
            productoId: $producto->id,
            accion: 'ajuste_existencias'
        );
    }

    public function created(Producto $producto): void
    {
        ServicioRegistroAuditoria::registrar(
            accion: 'producto_creado',
            tipoModelo: 'Producto',
            modeloId: $producto->id,
            productoId: $producto->id,
            campoModificado: 'existencias_actuales',
            valorAnterior: '0',
            valorNuevo: (string) $producto->existencias_actuales
        );
    }
}