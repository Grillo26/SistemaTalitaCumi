<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Exceptions\MaterialInactivoException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialSinStockException;

/**
 * Lectura del catálogo para 10.3 — Venta de materiales.
 */
interface MaterialDirectoryContract
{
    /**
     * @throws MaterialNotFoundException
     * @throws MaterialInactivoException
     * @throws MaterialSinStockException
     */
    public function obtenerParaVenta(int $materialId, int $sucursalId, int $cantidad): MaterialVentaResumen;

    /**
     * @throws MaterialNotFoundException
     */
    public function precioVigente(int $materialId): string;

    public function stockDisponible(int $materialId, int $sucursalId): int;
}
