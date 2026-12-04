<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Contracts\VentaReporteRendererContract;
use App\Modules\Inventario\Contracts\VentaReporteViewModel;
use App\Modules\Inventario\Exceptions\VentaPdfNoDisponibleException;

/**
 * Renderer de respaldo cuando dompdf no está instalado.
 */
final class UnavailableVentaReporteRenderer implements VentaReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(VentaReporteViewModel $viewModel): string
    {
        throw new VentaPdfNoDisponibleException;
    }
}
