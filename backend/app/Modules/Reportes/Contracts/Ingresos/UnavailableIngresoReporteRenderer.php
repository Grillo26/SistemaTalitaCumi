<?php

namespace App\Modules\Reportes\Contracts\Ingresos;

use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;

/**
 * Renderer de respaldo cuando dompdf no está instalado.
 */
final class UnavailableIngresoReporteRenderer implements IngresoReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(IngresoReporteViewModel $viewModel): string
    {
        throw new ReportePdfNoDisponibleException;
    }
}
