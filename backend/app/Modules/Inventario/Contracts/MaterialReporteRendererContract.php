<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Contrato de renderizado PDF del catálogo de materiales (10.2/RF-011).
 */
interface MaterialReporteRendererContract
{
    public function disponible(): bool;

    public function render(MaterialReporteViewModel $viewModel): string;
}
