<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Resultado de un ajuste de stock (10.2/RF-005).
 */
final readonly class MaterialStockResultado
{
    public function __construct(
        public int $materialId,
        public int $sucursalId,
        public int $stockAnterior,
        public int $stockNuevo,
        public int $version,
        public int $movimientoId,
    ) {}
}
