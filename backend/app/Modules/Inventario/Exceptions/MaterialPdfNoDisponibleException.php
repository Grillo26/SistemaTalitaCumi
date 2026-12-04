<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialPdfNoDisponibleException extends InventarioDomainException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct(
            'La exportación PDF del catálogo no está disponible en este entorno.',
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
        return 'MATERIAL_PDF_NO_DISPONIBLE';
    }
}
