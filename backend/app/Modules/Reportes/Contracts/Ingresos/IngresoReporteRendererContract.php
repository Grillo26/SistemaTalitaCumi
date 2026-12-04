<?php

namespace App\Modules\Reportes\Contracts\Ingresos;

/**
 * Renderer PDF del reporte de ingresos (09.1/RF-008).
 */
interface IngresoReporteRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(IngresoReporteViewModel $viewModel): string;
}
