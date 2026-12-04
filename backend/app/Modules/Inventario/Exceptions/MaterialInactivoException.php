<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialInactivoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El material está inactivo y no se puede vender.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_INACTIVO';
    }
}
