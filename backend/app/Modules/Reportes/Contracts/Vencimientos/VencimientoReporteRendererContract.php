<?php

namespace App\Modules\Reportes\Contracts\Vencimientos;

/**
 * Renderer PDF del reporte de vencimientos (09.3/RF-006).
 */
interface VencimientoReporteRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(VencimientoReporteViewModel $viewModel): string;
}
