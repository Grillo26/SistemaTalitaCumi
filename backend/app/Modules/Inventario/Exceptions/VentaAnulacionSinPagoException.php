<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaAnulacionSinPagoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La venta no tiene un pago vigente asociado para anular.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'VENTA_ANULACION_SIN_PAGO';
    }
}
