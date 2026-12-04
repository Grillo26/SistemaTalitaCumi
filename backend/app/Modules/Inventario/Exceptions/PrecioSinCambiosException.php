<?php

namespace App\Modules\Inventario\Exceptions;

final class PrecioSinCambiosException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El precio nuevo es igual al precio vigente.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PRECIO_SIN_CAMBIOS';
    }
}
