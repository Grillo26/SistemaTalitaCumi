<?php

namespace App\Modules\Inventario\Http\Resources;

use App\Models\User;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Support\InventarioAbilities;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Artículo del inventario general (10.1/RF-009).
 */
final class ArticuloInventarioResource extends JsonResource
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
            'unidad' => (string) ($this->unidad ?? 'unidad'),
            'cantidad' => (int) $this->cantidad,
            'estado' => (string) $this->estado,
            'estado_label' => EstadoArticulo::tryFrom((string) $this->estado)?->label()
                ?? (string) $this->estado,
            'sucursal' => $this->sucursal?->only(['id', 'codigo', 'nombre']),
            'categoria' => $this->categoria === null ? null : [
                'id' => (int) $this->categoria->id,
                'nombre' => (string) $this->categoria->nombre,
                'activo' => (bool) $this->categoria->activo,
            ],
            'ultimo_conteo' => $this->ultimo_conteo?->toDateString(),
            'version' => (int) $this->version,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $user === null
                ? ['update' => false, 'register_count' => false, 'deactivate' => false]
                : InventarioAbilities::forArticulo($user, $this->resource),
        ];
    }
}
