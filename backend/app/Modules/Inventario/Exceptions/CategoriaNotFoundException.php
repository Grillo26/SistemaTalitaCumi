<?php

namespace App\Modules\Inventario\Exceptions;

final class CategoriaNotFoundException extends InventarioDomainException
{
    public function __construct(int $id)
    {
        parent::__construct("No se encontró la categoría de inventario solicitada (ID {$id}).");
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'CATEGORIA_INVENTARIO_NOT_FOUND';
    }
}
