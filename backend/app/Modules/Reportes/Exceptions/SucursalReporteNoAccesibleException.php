<?php

namespace App\Modules\Reportes\Exceptions;

final class SucursalReporteNoAccesibleException extends ReportesDomainException
{
    public function __construct(string $message = 'No tenés acceso a la sucursal solicitada.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'REPORTE_SUCURSAL_NO_ACCESIBLE';
    }
}
