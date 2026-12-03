<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

use LogicException;

/**
 * PDF del reporte de anulaciones no disponible (08.04/RF-013).
 */
final class UnavailableAnulacionReportePdfRenderer implements AnulacionReportePdfRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(array $reporte): string
    {
        throw new LogicException('Exportación PDF de anulaciones pendiente de infraestructura.');
    }
}
