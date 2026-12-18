<?php

namespace App\Exceptions;

use DomainException;

class ExcepcionExistenciasInsuficientes extends DomainException
{
    public function __construct(public readonly array $faltantes, string $pedidoCodigo)
    {
        $detalles = array_map(
            fn (array $faltante) => sprintf(
                '%s (%s): solicitadas %d, disponibles %d',
                $faltante['nombre'],
                $faltante['sku'],
                $faltante['solicitado'],
                $faltante['disponible']
            ),
            $faltantes
        );

        parent::__construct("No se puede aprobar el pedido {$pedidoCodigo}: stock insuficiente. " . implode(' | ', $detalles));
    }
}