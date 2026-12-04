<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaMaterialNotFoundException extends InventarioDomainException
{
    public function __construct(int $id)
    {
        parent::__construct("No se encontró la venta de materiales solicitada (ID {$id}).");
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'VENTA_MATERIAL_NOT_FOUND';
    }
}
