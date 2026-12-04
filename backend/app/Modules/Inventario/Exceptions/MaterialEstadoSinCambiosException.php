<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialEstadoSinCambiosException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El material ya tiene el estado solicitado.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_ESTADO_SIN_CAMBIOS';
    }
}
