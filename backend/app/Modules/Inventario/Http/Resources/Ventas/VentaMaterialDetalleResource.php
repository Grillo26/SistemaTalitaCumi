<?php

namespace App\Modules\Inventario\Http\Resources\Ventas;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Línea de una venta de materiales (10.3/RF-008).
 */
final class VentaMaterialDetalleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'material_id' => (int) $this->material_id,
            'nombre' => (string) $this->nombre_snapshot,
            'material' => $this->material === null ? null : [
                'id' => (int) $this->material->id,
                'nombre' => (string) $this->material->nombre,
                'activo' => (bool) $this->material->activo,
            ],
            'precio_unitario' => (string) $this->precio_unitario,
            'cantidad' => (int) $this->cantidad,
            'subtotal' => (string) $this->subtotal,
        ];
    }
}
