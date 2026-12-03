<?php

namespace App\Modules\Reportes\Exceptions;

use Throwable;

final class ReportePdfNoDisponibleException extends ReportesDomainException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'El PDF del reporte no está disponible: falta instalar el renderizador autorizado.',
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
        return 'PDF_UNAVAILABLE';
    }
}
