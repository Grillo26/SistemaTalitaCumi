<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialExportacionMuyGrandeException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La exportación del catálogo supera el máximo permitido. Reducí los filtros.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_EXPORTACION_MUY_GRANDE';
    }
}
