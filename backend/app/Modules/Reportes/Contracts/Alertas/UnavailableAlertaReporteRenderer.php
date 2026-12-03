<?php

namespace App\Modules\Reportes\Contracts\Alertas;

use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;

/**
 * Fallback cuando dompdf no está instalado.
 */
final class UnavailableAlertaReporteRenderer implements AlertaReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(AlertaReporteViewModel $viewModel): string
    {
        throw new ReportePdfNoDisponibleException;
    }
}
