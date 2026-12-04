<?php

namespace App\Modules\Inventario\Exceptions;

final class StockSinCambiosException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El stock nuevo es igual al stock actual.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'STOCK_SIN_CAMBIOS';
    }
}
