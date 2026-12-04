<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Models\VentaMaterialDetalle;

/**
 * Implementación real de la consulta de ventas para 10.2/RN-004.
 *
 * Considera cualquier venta registrada, incluso anulada, para bloquear la
 * edición descriptiva del material.
 */
final class EloquentMaterialVentasUsage implements MaterialVentasUsageContract
{
    public function tieneVentas(int $materialId): bool
    {
        return VentaMaterialDetalle::query()
            ->where('material_id', $materialId)
            ->exists();
    }

    public function conteoVentas(int $materialId): int
    {
        return VentaMaterialDetalle::query()
            ->where('material_id', $materialId)
            ->count();
    }

    /**
     * @param  list<int>  $materialIds
     * @return array<int, bool>
     */
    public function tieneVentasEn(array $materialIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $materialIds)));
        $resultado = array_fill_keys($ids, false);

        if ($ids === []) {
            return [];
        }

        $conVentas = VentaMaterialDetalle::query()
            ->whereIn('material_id', $ids)
            ->distinct()
            ->pluck('material_id');

        foreach ($conVentas as $materialId) {
            $resultado[(int) $materialId] = true;
        }

        return $resultado;
    }
}
