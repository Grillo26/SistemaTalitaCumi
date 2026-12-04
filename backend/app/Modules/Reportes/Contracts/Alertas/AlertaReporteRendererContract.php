<?php

namespace App\Modules\Reportes\Contracts\Alertas;

/**
 * Renderer PDF del panel de alertas de próximo pago (09.2/RF-013).
 */
interface AlertaReporteRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(AlertaReporteViewModel $viewModel): string;
}
