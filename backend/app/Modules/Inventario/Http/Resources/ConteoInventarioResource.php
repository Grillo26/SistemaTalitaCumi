<?php

namespace App\Modules\Inventario\Http\Resources;

use App\Modules\Inventario\Enums\EstadoArticulo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila del historial de conteos (10.1/RF-005).
 */
final class ConteoInventarioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $esBaja = EstadoArticulo::esBaja((string) $this->estado);

        return [
            'id' => (int) $this->id,
            'cantidad' => (int) $this->cantidad,
            'estado' => (string) $this->estado,
            'estado_label' => EstadoArticulo::tryFrom((string) $this->estado)?->label()
                ?? (string) $this->estado,
            'es_baja' => $esBaja,
            'tipo' => $esBaja ? 'baja' : 'conteo',
            'tipo_label' => $esBaja ? 'Baja' : 'Conteo',
            'fecha' => $this->fecha?->toDateString(),
            'observaciones' => $this->observaciones,
            'motivo' => $this->motivo,
            'usuario' => $this->usuario === null ? null : [
                'id' => (int) $this->usuario->id,
                'nombre' => (string) $this->usuario->name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
