<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Models\MaterialPrecioHistorial;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Historial de precios de un material (10.2/RF-004).
 */
final class ListPreciosMaterialQuery
{
    public function __construct(private readonly GetMaterialQuery $getMaterial) {}

    public function __invoke(
        int $materialId,
        int $actorId,
        bool $hasGlobalScope,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        ($this->getMaterial)($materialId, $actorId, $hasGlobalScope);

        return MaterialPrecioHistorial::query()
            ->with('usuario')
            ->where('material_id', $materialId)
            ->orderByDesc('vigente_desde')
            ->orderByDesc('id')
            ->paginate(max(1, min($perPage, 50)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }
}
