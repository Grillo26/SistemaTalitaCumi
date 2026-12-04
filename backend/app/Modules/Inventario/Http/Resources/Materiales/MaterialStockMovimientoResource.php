<?php

namespace App\Modules\Inventario\Http\Resources\Materiales;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Movimiento de stock (10.2/RF-005).
 */
final class MaterialStockMovimientoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'sucursal' => $this->sucursal?->only(['id', 'codigo', 'nombre']),
            'tipo' => (string) $this->tipo,
            'tipo_label' => $this->tipo_label,
            'cantidad' => (int) $this->cantidad,
            'es_entrada' => $this->es_entrada,
            'stock_anterior' => (int) $this->stock_anterior,
            'stock_nuevo' => (int) $this->stock_nuevo,
            'motivo' => $this->motivo,
            'referencia_tipo' => $this->referencia_tipo,
            'referencia_id' => $this->referencia_id === null ? null : (int) $this->referencia_id,
            'usuario' => $this->usuario === null ? null : [
                'id' => (int) $this->usuario->id,
                'nombre' => (string) $this->usuario->name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
