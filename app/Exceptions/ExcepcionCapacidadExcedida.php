<?php

namespace App\Exceptions;

use App\Support\ComprobacionCapacidad;
use DomainException;


class ExcepcionCapacidadExcedida extends DomainException
{
    public function __construct(
        public readonly ComprobacionCapacidad $comprobacion, string $mensaje
    ) {
        parent::__construct($mensaje);
    }
}