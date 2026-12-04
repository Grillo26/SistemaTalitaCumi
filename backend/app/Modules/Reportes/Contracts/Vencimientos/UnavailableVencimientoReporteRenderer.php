<?php

namespace App\Modules\Reportes\Contracts\Vencimientos;

use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;

/**
 * Fallback cuando dompdf no está instalado.
 */
final class UnavailableVencimientoReporteRenderer implements VencimientoReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(VencimientoReporteViewModel $viewModel): string
    {
        throw new ReportePdfNoDisponibleException;
    }
}
