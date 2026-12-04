<?php

namespace App\Modules\Inventario\Http\Resources\Materiales;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Stock de un material en una sucursal (10.2/RF-005).
 */
final class MaterialStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'sucursal' => $this->sucursal?->only(['id', 'codigo', 'nombre']),
            'stock' => (int) $this->stock,
            'version' => (int) $this->version,
        ];
    }
}
