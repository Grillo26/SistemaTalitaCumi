<?php

namespace App\Modules\Reportes\Contracts\Analitica;

/**
 * Renderer PDF del reporte analítico 9.4.
 */
interface AnaliticaReporteRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(AnaliticaReporteViewModel $viewModel): string;
}
