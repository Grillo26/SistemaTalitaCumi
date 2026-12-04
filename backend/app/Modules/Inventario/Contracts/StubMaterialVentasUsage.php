<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Stub de consulta de ventas mientras 10.3 no exista.
 */
final class StubMaterialVentasUsage implements MaterialVentasUsageContract
{
    public function tieneVentas(int $materialId): bool
    {
        return false;
    }

    public function conteoVentas(int $materialId): int
    {
        return 0;
    }

    /**
     * @param  list<int>  $materialIds
     * @return array<int, bool>
     */
    public function tieneVentasEn(array $materialIds): array
    {
        $resultado = [];

        foreach ($materialIds as $materialId) {
            $resultado[(int) $materialId] = false;
        }

        return $resultado;
    }
}
