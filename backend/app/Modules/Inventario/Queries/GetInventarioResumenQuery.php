<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;

/**
 * Resumen del inventario para las tarjetas del listado (10.1/RF-008, RF-014).
 */
final class GetInventarioResumenQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @return array{total:int, faltantes:int, sin_stock:int, danados:int, de_baja:int}
     */
    public function __invoke(
        int $actorId,
        bool $hasGlobalScope,
        ?int $sucursalId = null,
    ): array {
        $query = ArticuloInventario::query();

        if (! $hasGlobalScope) {
            $accessibleBranchIds = $this->access->accesibles($actorId);

            if ($accessibleBranchIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('sucursal_id', $accessibleBranchIds);
            }
        }

        if ($sucursalId !== null) {
            $query->where('sucursal_id', $sucursalId);
        }

        $row = $query
            ->selectRaw(<<<'SQL'
                count(*) as total,
                sum(case when estado <> 'de_baja' and (cantidad = 0 or estado = 'danado') then 1 else 0 end) as faltantes,
                sum(case when estado <> 'de_baja' and cantidad = 0 then 1 else 0 end) as sin_stock,
                sum(case when estado = 'danado' then 1 else 0 end) as danados,
                sum(case when estado = 'de_baja' then 1 else 0 end) as de_baja
            SQL)
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'faltantes' => (int) ($row->faltantes ?? 0),
            'sin_stock' => (int) ($row->sin_stock ?? 0),
            'danados' => (int) ($row->danados ?? 0),
            'de_baja' => (int) ($row->de_baja ?? 0),
        ];
    }
}
