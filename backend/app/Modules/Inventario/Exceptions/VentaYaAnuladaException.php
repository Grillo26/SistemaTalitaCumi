<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaYaAnuladaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La venta ya está anulada.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'VENTA_YA_ANULADA';
    }
}
