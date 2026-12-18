<?php

namespace App\Exceptions;

use DomainException;

class ExcepcionEntrega extends DomainException
{
    public function __construct(string $mensaje, public readonly int $estado = 422)
    {
        parent::__construct($mensaje);
    }
}