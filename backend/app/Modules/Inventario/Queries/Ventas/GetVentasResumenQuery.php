<?php

namespace App\Modules\Inventario\Queries\Ventas;

use App\Models\User;

/**
 * Totales del listado filtrado de ventas (10.3/RF-007, RF-015).
 */
final class GetVentasResumenQuery
{
    public function __construct(private readonly ListVentasQuery $ventas) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{total:int, pagadas:int, anuladas:int, monto_pagado:string, monto_anulado:string}
     */
    public function __invoke(array $filtros, User $actor): array
    {
        $row = $this->ventas
            ->builder($filtros, $actor)
            ->reorder()
            ->selectRaw(<<<'SQL'
                count(*) as total,
                coalesce(sum(case when venta_material.estado = 'pagada' then 1 else 0 end), 0) as pagadas,
                coalesce(sum(case when venta_material.estado = 'anulada' then 1 else 0 end), 0) as anuladas,
                coalesce(sum(case when venta_material.estado = 'pagada' then venta_material.total else 0 end), 0) as monto_pagado,
                coalesce(sum(case when venta_material.estado = 'anulada' then venta_material.total else 0 end), 0) as monto_anulado
            SQL)
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'pagadas' => (int) ($row->pagadas ?? 0),
            'anuladas' => (int) ($row->anuladas ?? 0),
            'monto_pagado' => bcadd((string) ($row->monto_pagado ?? '0'), '0', 2),
            'monto_anulado' => bcadd((string) ($row->monto_anulado ?? '0'), '0', 2),
        ];
    }
}
