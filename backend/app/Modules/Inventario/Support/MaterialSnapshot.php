<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;
use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Inventario\Models\MaterialStockSucursal;

/**
 * Snapshots de auditoría del catálogo de materiales (10.2/RF-013).
 */
final class MaterialSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function material(MaterialDidactico $material): array
    {
        return [
            'id' => (int) $material->id,
            'categoria_id' => (int) $material->categoria_id,
            'nombre' => (string) $material->nombre,
            'descripcion' => $material->descripcion,
            'precio' => (string) $material->precio,
            'stock_minimo' => (int) $material->stock_minimo,
            'activo' => (bool) $material->activo,
            'version' => (int) $material->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function categoria(MaterialCategoria $categoria): array
    {
        return [
            'id' => (int) $categoria->id,
            'nombre' => (string) $categoria->nombre,
            'descripcion' => $categoria->descripcion,
            'activo' => (bool) $categoria->activo,
            'version' => (int) $categoria->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function precio(MaterialPrecioHistorial $precio): array
    {
        return [
            'id' => (int) $precio->id,
            'material_id' => (int) $precio->material_id,
            'precio_anterior' => $precio->precio_anterior,
            'precio_nuevo' => (string) $precio->precio_nuevo,
            'vigente_desde' => $precio->vigente_desde?->toDateString(),
            'motivo' => $precio->motivo,
            'usuario_id' => (int) $precio->usuario_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function stock(MaterialStockSucursal $stock): array
    {
        return [
            'id' => (int) $stock->id,
            'material_id' => (int) $stock->material_id,
            'sucursal_id' => (int) $stock->sucursal_id,
            'stock' => (int) $stock->stock,
            'version' => (int) $stock->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function movimiento(MaterialStockMovimiento $movimiento): array
    {
        return [
            'id' => (int) $movimiento->id,
            'material_id' => (int) $movimiento->material_id,
            'sucursal_id' => (int) $movimiento->sucursal_id,
            'tipo' => (string) $movimiento->tipo,
            'cantidad' => (int) $movimiento->cantidad,
            'stock_anterior' => (int) $movimiento->stock_anterior,
            'stock_nuevo' => (int) $movimiento->stock_nuevo,
            'motivo' => $movimiento->motivo,
            'referencia_tipo' => $movimiento->referencia_tipo,
            'referencia_id' => $movimiento->referencia_id,
            'usuario_id' => (int) $movimiento->usuario_id,
        ];
    }
}
