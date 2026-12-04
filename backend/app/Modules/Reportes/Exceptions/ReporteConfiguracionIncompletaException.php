<?php

namespace App\Modules\Reportes\Exceptions;

final class ReporteConfiguracionIncompletaException extends ReportesDomainException
{
    public function __construct(string $message = 'La configuración del reporte está incompleta.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'REPORTE_CONFIGURACION_INCOMPLETA';
    }
}
