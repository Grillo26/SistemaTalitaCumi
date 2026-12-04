<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Exceptions\VentaPdfNoDisponibleException;

/**
 * Renderer del reporte de ventas de materiales (10.3/RF-015).
 */
interface VentaReporteRendererContract
{
    public function disponible(): bool;

    /**
     * @throws VentaPdfNoDisponibleException
     */
    public function render(VentaReporteViewModel $viewModel): string;
}
