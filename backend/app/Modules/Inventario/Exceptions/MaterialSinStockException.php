<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialSinStockException extends InventarioDomainException
{
    public function __construct(
        public readonly ?int $materialId = null,
        public readonly ?int $stockActual = null,
        public readonly ?int $cantidadSolicitada = null,
    ) {
        parent::__construct('No hay stock suficiente del material para completar la operación.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_SIN_STOCK';
    }
}
