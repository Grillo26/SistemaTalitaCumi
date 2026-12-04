<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialCategoriaNotFoundException extends InventarioDomainException
{
    public function __construct(int $id)
    {
        parent::__construct("No se encontró la categoría de materiales solicitada (ID {$id}).");
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_CATEGORIA_NOT_FOUND';
    }
}
