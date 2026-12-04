<?php

namespace App\Modules\Reportes\Exceptions;

final class ReporteExportacionMuyGrandeException extends ReportesDomainException
{
    public function __construct(string $message = 'La exportación supera el máximo permitido. Reducí los filtros.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'REPORTE_EXPORT_TOO_LARGE';
    }
}
