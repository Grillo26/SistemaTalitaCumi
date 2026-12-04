<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialNotFoundException extends InventarioDomainException
{
    public function __construct(int $id)
    {
        parent::__construct("No se encontró el material didáctico solicitado (ID {$id}).");
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_NOT_FOUND';
    }
}
