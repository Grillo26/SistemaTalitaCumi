<?php

namespace App\Modules\Inventario\Exceptions;

final class SucursalNoAccesibleException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('No tenés acceso a esta sucursal.');
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'INVENTARIO_SUCURSAL_NO_ACCESIBLE';
    }
}
