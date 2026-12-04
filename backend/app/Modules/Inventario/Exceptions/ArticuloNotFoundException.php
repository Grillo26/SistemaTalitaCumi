<?php

namespace App\Modules\Inventario\Exceptions;

final class ArticuloNotFoundException extends InventarioDomainException
{
    public function __construct(int $id)
    {
        parent::__construct("No se encontró el artículo de inventario solicitado (ID {$id}).");
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'ARTICULO_INVENTARIO_NOT_FOUND';
    }
}
