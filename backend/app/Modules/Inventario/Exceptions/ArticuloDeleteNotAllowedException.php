<?php

namespace App\Modules\Inventario\Exceptions;

final class ArticuloDeleteNotAllowedException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('Los artículos de inventario no se eliminan. Dalos de baja con un motivo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ARTICULO_DELETE_NOT_ALLOWED';
    }
}
