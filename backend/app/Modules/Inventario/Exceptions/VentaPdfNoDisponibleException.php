<?php

namespace App\Modules\Inventario\Exceptions;

final class VentaPdfNoDisponibleException extends InventarioDomainException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('El PDF del reporte de ventas no está disponible en este servidor.', 0, $previous);
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'VENTA_PDF_NO_DISPONIBLE';
    }
}
