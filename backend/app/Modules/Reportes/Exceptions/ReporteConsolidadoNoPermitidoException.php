<?php

namespace App\Modules\Reportes\Exceptions;

final class ReporteConsolidadoNoPermitidoException extends ReportesDomainException
{
    public function __construct()
    {
        parent::__construct('No tenés permiso para consultar el consolidado de sucursales.');
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'REPORTE_CONSOLIDADO_NO_PERMITIDO';
    }
}
