<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Models\MaterialDidactico;

/**
 * Resumen del catálogo para la sucursal seleccionada (10.2/RF-010).
 */
final class GetMaterialesResumenQuery
{
    /**
     * @return array{total:int, activos:int, inactivos:int, stock_bajo:int, sin_stock:int}
     */
    public function __invoke(int $sucursalId): array
    {
        $row = MaterialDidactico::query()
            ->leftJoin('material_stock_sucursal as stock', function ($join) use ($sucursalId): void {
                $join->on('stock.material_id', '=', 'material_didactico.id')
                    ->where('stock.sucursal_id', '=', $sucursalId);
            })
            ->selectRaw(<<<'SQL'
                count(*) as total,
                sum(case when material_didactico.activo = true then 1 else 0 end) as activos,
                sum(case when material_didactico.activo = false then 1 else 0 end) as inactivos,
                sum(case when material_didactico.activo = true and coalesce(stock.stock, 0) < material_didactico.stock_minimo then 1 else 0 end) as stock_bajo,
                sum(case when material_didactico.activo = true and coalesce(stock.stock, 0) = 0 then 1 else 0 end) as sin_stock
            SQL)
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'activos' => (int) ($row->activos ?? 0),
            'inactivos' => (int) ($row->inactivos ?? 0),
            'stock_bajo' => (int) ($row->stock_bajo ?? 0),
            'sin_stock' => (int) ($row->sin_stock ?? 0),
        ];
    }
}
