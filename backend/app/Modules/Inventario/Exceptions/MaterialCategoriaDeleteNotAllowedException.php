<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialCategoriaDeleteNotAllowedException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('Las categorías de materiales no se eliminan. Desactivalas para conservar el historial.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_CATEGORIA_DELETE_NOT_ALLOWED';
    }
}
