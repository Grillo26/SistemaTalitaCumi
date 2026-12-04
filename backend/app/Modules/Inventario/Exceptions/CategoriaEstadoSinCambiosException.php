<?php

namespace App\Modules\Inventario\Exceptions;

final class CategoriaEstadoSinCambiosException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La categoría ya tiene el estado solicitado.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CATEGORIA_ESTADO_SIN_CAMBIOS';
    }
}
