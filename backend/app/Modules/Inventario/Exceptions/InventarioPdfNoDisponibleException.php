<?php

namespace App\Modules\Inventario\Exceptions;

use Throwable;

final class InventarioPdfNoDisponibleException extends InventarioDomainException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'La exportación PDF no está disponible en este entorno.',
            0,
            $previous,
        );
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'INVENTARIO_PDF_NO_DISPONIBLE';
    }
}
