<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Exceptions\InventarioPdfNoDisponibleException;

/**
 * Renderer de respaldo cuando dompdf no está disponible.
 */
final class UnavailableInventarioReporteRenderer implements InventarioReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(InventarioReporteViewModel $viewModel): string
    {
        throw new InventarioPdfNoDisponibleException;
    }
}
