<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Exceptions\MaterialPdfNoDisponibleException;

final class UnavailableMaterialReporteRenderer implements MaterialReporteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(MaterialReporteViewModel $viewModel): string
    {
        throw new MaterialPdfNoDisponibleException;
    }
}
