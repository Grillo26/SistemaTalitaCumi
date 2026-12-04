<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Models\ConteoInventario;

/**
 * Snapshots de auditoría del inventario general (10.1/RF-013).
 */
final class InventarioSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function articulo(ArticuloInventario $articulo): array
    {
        return [
            'id' => (int) $articulo->id,
            'sucursal_id' => (int) $articulo->sucursal_id,
            'categoria_id' => (int) $articulo->categoria_id,
            'nombre' => (string) $articulo->nombre,
            'descripcion' => $articulo->descripcion,
            'unidad' => $articulo->unidad,
            'cantidad' => (int) $articulo->cantidad,
            'estado' => (string) $articulo->estado,
            'ultimo_conteo' => $articulo->ultimo_conteo?->toDateString(),
            'version' => (int) $articulo->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function categoria(CategoriaInventario $categoria): array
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
    public static function conteo(ConteoInventario $conteo): array
    {
        return [
            'id' => (int) $conteo->id,
            'articulo_id' => (int) $conteo->articulo_id,
            'cantidad' => (int) $conteo->cantidad,
            'estado' => (string) $conteo->estado,
            'fecha' => $conteo->fecha?->toDateString(),
            'observaciones' => $conteo->observaciones,
            'motivo' => $conteo->motivo,
            'usuario_id' => (int) $conteo->usuario_id,
        ];
    }
}
