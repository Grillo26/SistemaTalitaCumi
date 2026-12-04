<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Consulta de ventas registradas para bloquear la edición descriptiva
 * (10.2/RN-004).
 *
 * 10.3 reemplazará el stub por la implementación real.
 */
interface MaterialVentasUsageContract
{
    public function tieneVentas(int $materialId): bool;

    public function conteoVentas(int $materialId): int;

    /**
     * @param  list<int>  $materialIds
     * @return array<int, bool>
     */
    public function tieneVentasEn(array $materialIds): array;
}
