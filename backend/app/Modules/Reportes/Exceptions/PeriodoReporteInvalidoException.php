<?php

namespace App\Modules\Reportes\Exceptions;

final class PeriodoReporteInvalidoException extends ReportesDomainException
{
    public function __construct(string $message = 'El período del reporte no es válido.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'REPORTE_PERIODO_INVALIDO';
    }
}
