<?php

namespace App\Modules\Inventario\Http\Resources\Materiales;

use App\Models\User;
use App\Modules\Inventario\Support\MaterialAbilities;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Material del catálogo (10.2/RF-009).
 */
final class MaterialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $tieneVentas = (bool) ($this->tiene_ventas ?? false);
        $stockActual = $this->stock_actual ?? null;
        $stockBajo = $stockActual !== null
            && (int) $stockActual < (int) $this->stock_minimo;

        return [
            'id' => (int) $this->id,
            'nombre' => (string) $this->nombre,
            'descripcion' => $this->descripcion,
            'categoria' => $this->categoria === null ? null : [
                'id' => (int) $this->categoria->id,
                'nombre' => (string) $this->categoria->nombre,
                'activo' => (bool) $this->categoria->activo,
            ],
            'precio' => (string) $this->precio,
            'stock_minimo' => (int) $this->stock_minimo,
            'activo' => (bool) $this->activo,
            'estado' => $this->activo ? 'activo' : 'inactivo',
            'stock_actual' => $stockActual === null ? null : (int) $stockActual,
            'stock_version' => $this->stock_version === null ? null : (int) $this->stock_version,
            'stock_bajo' => $stockBajo,
            'stocks' => $this->relationLoaded('stocks')
                ? MaterialStockResource::collection($this->stocks)->resolve($request)
                : [],
            'tiene_ventas' => $tieneVentas,
            'ventas_count' => (int) ($this->ventas_count ?? 0),
            'version' => (int) $this->version,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $user === null
                ? ['update' => false, 'change_price' => false, 'adjust_stock' => false, 'change_status' => false, 'delete' => false]
                : MaterialAbilities::forMaterial($user, $this->resource, $tieneVentas),
        ];
    }
}
