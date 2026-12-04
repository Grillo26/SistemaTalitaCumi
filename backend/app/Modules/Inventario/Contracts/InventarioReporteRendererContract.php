<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Contrato de renderizado PDF del inventario general (10.1/RF-010).
 */
interface InventarioReporteRendererContract
{
    public function disponible(): bool;

    public function render(InventarioReporteViewModel $viewModel): string;
}
