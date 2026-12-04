<?php

namespace App\Modules\Inventario\Http\Resources;

use App\Models\User;
use App\Modules\Inventario\Support\InventarioAbilities;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Categoría de inventario (10.1/RF-002).
 */
final class CategoriaInventarioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            'id' => (int) $this->id,
            'nombre' => (string) $this->nombre,
            'descripcion' => $this->descripcion,
            'activo' => (bool) $this->activo,
            'estado' => $this->activo ? 'activo' : 'inactivo',
            'articulos_total_count' => isset($this->articulos_total_count)
                ? (int) $this->articulos_total_count
                : null,
            'articulos_activos_count' => isset($this->articulos_activos_count)
                ? (int) $this->articulos_activos_count
                : null,
            'version' => (int) $this->version,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $user === null
                ? ['view' => false, 'create' => false, 'update' => false, 'change_status' => false, 'delete' => false]
                : InventarioAbilities::forCategoria($user),
        ];
    }
}
