<?php

namespace App\Modules\Inventario\Exceptions;

final class InventarioExportacionMuyGrandeException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La exportación supera el máximo permitido. Reducí los filtros.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'INVENTARIO_EXPORTACION_MUY_GRANDE';
    }
}
