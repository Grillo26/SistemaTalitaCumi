<?php

namespace App\Modules\Reportes\Exceptions;

final class TipoReporteNoPermitidoException extends ReportesDomainException
{
    public function __construct(string $tipo)
    {
        $etiqueta = match ($tipo) {
            'semanal' => 'semanal',
            'rango' => 'por rango de fechas',
            default => 'diario',
        };

        parent::__construct("No tenés permiso para consultar el reporte {$etiqueta}.");
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'REPORTE_TIPO_NO_PERMITIDO';
    }
}
