<?php

namespace App\Modules\Reportes\Exceptions;

final class RangoReporteMuyGrandeException extends ReportesDomainException
{
    public function __construct(int $maximo)
    {
        parent::__construct("El rango supera el máximo permitido de {$maximo} días. Reducí el período.");
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'REPORTE_RANGO_MUY_GRANDE';
    }
}
