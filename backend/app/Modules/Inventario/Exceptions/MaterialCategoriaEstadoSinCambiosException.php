<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialCategoriaEstadoSinCambiosException extends InventarioDomainException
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
        return 'MATERIAL_CATEGORIA_ESTADO_SIN_CAMBIOS';
    }
}
