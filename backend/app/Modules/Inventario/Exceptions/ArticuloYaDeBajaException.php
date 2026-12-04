<?php

namespace App\Modules\Inventario\Exceptions;

final class ArticuloYaDeBajaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El artículo ya está dado de baja.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ARTICULO_YA_DE_BAJA';
    }
}
