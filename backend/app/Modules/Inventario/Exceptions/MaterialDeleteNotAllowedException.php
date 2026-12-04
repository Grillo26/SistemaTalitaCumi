<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialDeleteNotAllowedException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('Los materiales didácticos no se eliminan. Inactivalos para conservar el historial.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_DELETE_NOT_ALLOWED';
    }
}
