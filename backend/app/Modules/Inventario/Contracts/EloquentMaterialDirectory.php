<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Exceptions\MaterialInactivoException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialSinStockException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialStockSucursal;

/**
 * Implementación Eloquent del directorio de materiales para 10.3.
 */
final class EloquentMaterialDirectory implements MaterialDirectoryContract
{
    public function obtenerParaVenta(int $materialId, int $sucursalId, int $cantidad): MaterialVentaResumen
    {
        $material = MaterialDidactico::query()->find($materialId);

        if ($material === null) {
            throw new MaterialNotFoundException($materialId);
        }

        if (! $material->activo) {
            throw new MaterialInactivoException;
        }

        $stock = $this->stockDisponible($materialId, $sucursalId);

        if ($cantidad <= 0 || $stock < $cantidad) {
            throw new MaterialSinStockException($materialId, $stock, $cantidad);
        }

        return new MaterialVentaResumen(
            id: (int) $material->id,
            nombre: (string) $material->nombre,
            precio: (string) $material->precio,
            stock: $stock,
            stockMinimo: (int) $material->stock_minimo,
            activo: (bool) $material->activo,
        );
    }

    public function precioVigente(int $materialId): string
    {
        $precio = MaterialDidactico::query()
            ->whereKey($materialId)
            ->value('precio');

        if ($precio === null) {
            throw new MaterialNotFoundException($materialId);
        }

        return (string) $precio;
    }

    public function stockDisponible(int $materialId, int $sucursalId): int
    {
        $stock = MaterialStockSucursal::query()
            ->where('material_id', $materialId)
            ->where('sucursal_id', $sucursalId)
            ->value('stock');

        return $stock === null ? 0 : (int) $stock;
    }
}
