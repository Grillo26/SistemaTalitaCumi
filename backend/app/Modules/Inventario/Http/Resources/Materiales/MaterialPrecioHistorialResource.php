<?php

namespace App\Modules\Inventario\Http\Resources\Materiales;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila del historial de precios (10.2/RF-004).
 */
final class MaterialPrecioHistorialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'precio_anterior' => $this->precio_anterior === null ? null : (string) $this->precio_anterior,
            'precio_nuevo' => (string) $this->precio_nuevo,
            'vigente_desde' => $this->vigente_desde?->toDateString(),
            'motivo' => $this->motivo,
            'usuario' => $this->usuario === null ? null : [
                'id' => (int) $this->usuario->id,
                'nombre' => (string) $this->usuario->name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
