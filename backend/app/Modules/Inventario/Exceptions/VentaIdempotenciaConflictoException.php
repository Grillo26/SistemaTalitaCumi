<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaIdempotenciaConflictoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La clave de idempotencia ya fue usada con datos distintos.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'VENTA_IDEMPOTENCIA_CONFLICTO';
    }
}
