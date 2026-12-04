<?php

namespace App\Modules\Inventario\Exceptions;

final class ArticuloDeBajaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El artículo está dado de baja y no admite nuevas operaciones.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ARTICULO_DE_BAJA';
    }
}
