<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaExportacionMuyGrandeException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La exportación de ventas supera el máximo permitido. Reducí los filtros.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'VENTA_EXPORTACION_MUY_GRANDE';
    }
}
