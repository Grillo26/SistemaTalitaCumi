<?php

namespace App\Modules\Reportes\Contracts\Analitica;

use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;

/**
 * Fallback cuando dompdf no está instalado.
 */
final class UnavailableAnaliticaReporteRenderer implements AnaliticaReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(AnaliticaReporteViewModel $viewModel): string
    {
        throw new ReportePdfNoDisponibleException;
    }
}
