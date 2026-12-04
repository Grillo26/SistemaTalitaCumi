<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaDeleteNotAllowedException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('Las ventas de materiales no se eliminan. Anulalas con un motivo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'VENTA_DELETE_NOT_ALLOWED';
    }
}
