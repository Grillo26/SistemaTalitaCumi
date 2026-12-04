<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Resumen mínimo de un material para ventas y selectores de 10.3.
 */
final readonly class MaterialVentaResumen
{
    public function __construct(
        public int $id,
        public string $nombre,
        public string $precio,
        public int $stock,
        public int $stockMinimo,
        public bool $activo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'precio' => $this->precio,
            'stock' => $this->stock,
            'stock_minimo' => $this->stockMinimo,
            'activo' => $this->activo,
        ];
    }
}
