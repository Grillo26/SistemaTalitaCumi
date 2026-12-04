<?php

namespace App\Modules\Inventario\Queries\Ventas;

use App\Modules\Inventario\Exceptions\VentaMaterialNotFoundException;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Support\MaterialBranchScope;

/**
 * Ficha de una venta de materiales (10.3/RF-008).
 */
final class GetVentaQuery
{
    public function __construct(private readonly MaterialBranchScope $scope) {}

    public function __invoke(int $ventaId, int $actorId, bool $hasGlobalScope): VentaMaterial
    {
        $venta = VentaMaterial::query()
            ->with([
                'detalles.material',
                'paciente',
                'tutor',
                'sucursal',
                'usuario',
                'anuladaPor',
                'pagos',
            ])
            ->find($ventaId);

        if ($venta === null) {
            throw new VentaMaterialNotFoundException($ventaId);
        }

        $this->scope->assertAcceso($actorId, (int) $venta->sucursal_id, $hasGlobalScope);

        return $venta;
    }
}
