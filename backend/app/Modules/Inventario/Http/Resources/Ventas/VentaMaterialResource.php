<?php

namespace App\Modules\Inventario\Http\Resources\Ventas;

use App\Models\User;
use App\Modules\Inventario\Support\VentaAbilities;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\PagoSnapshot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Venta de materiales con su pago y detalle (10.3/RF-008).
 */
final class VentaMaterialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        $pagos = $this->relationLoaded('pagos') ? $this->pagos : collect();
        /** @var Pago|null $pago */
        $pago = $pagos
            ->filter(static fn (Pago $pago): bool => $pago->estado->value === 'vigente')
            ->sortByDesc('id')
            ->first()
            ?? $pagos->sortByDesc('id')->first();

        $detalles = $this->relationLoaded('detalles') ? $this->detalles : collect();

        return [
            'id' => (int) $this->id,
            'fecha_venta' => $this->fecha_venta?->toDateString(),
            'estado' => $this->estado->value,
            'estado_label' => $this->estado->label(),
            'total' => (string) $this->total,
            'comprador_nombre' => $this->comprador_nombre,
            'sucursal' => $this->sucursal === null ? null : [
                'id' => (int) $this->sucursal->id,
                'codigo' => (string) $this->sucursal->codigo,
                'nombre' => (string) $this->sucursal->nombre,
            ],
            'paciente' => $this->paciente === null ? null : [
                'id' => (int) $this->paciente->id,
                'codigo' => (string) $this->paciente->codigo,
                'nombre' => (string) $this->paciente->nombre_completo,
            ],
            'tutor' => $this->tutor === null ? null : [
                'id' => (int) $this->tutor->id,
                'nombre' => (string) $this->tutor->nombre_completo,
            ],
            'usuario' => $this->usuario === null ? null : [
                'id' => (int) $this->usuario->id,
                'nombre' => (string) $this->usuario->name,
            ],
            'pago' => $pago === null ? null : [
                'id' => (int) $pago->id,
                'numero_correlativo' => (string) $pago->numero_correlativo,
                'numero_comprobante' => PagoSnapshot::numeroComprobante($pago),
                'fecha_pago' => $pago->fecha_pago?->toDateString(),
                'monto' => (string) $pago->monto,
                'medio_pago' => (string) $pago->medio_pago,
                'referencia_pago' => $pago->referencia_pago,
                'estado' => $pago->estado->value,
                'estado_label' => $pago->estado->label(),
                'grupo_pago_id' => (string) $pago->grupo_pago_id,
            ],
            'detalles' => $this->relationLoaded('detalles')
                ? VentaMaterialDetalleResource::collection($detalles)->resolve($request)
                : [],
            'items_count' => $detalles->count(),
            'unidades' => (int) $detalles->sum('cantidad'),
            'anulacion' => $this->anulada_en === null ? null : [
                'anulada_en' => $this->anulada_en?->toIso8601String(),
                'anulada_por' => $this->anulada_por === null ? null : (int) $this->anulada_por,
                'usuario' => $this->anuladaPor === null ? null : (string) $this->anuladaPor->name,
                'motivo' => $this->motivo_anulacion,
                'observaciones' => $this->observaciones_anulacion,
            ],
            'can' => $user === null
                ? ['view' => false, 'annul' => false]
                : VentaAbilities::forVenta($user, $this->resource),
        ];
    }
}
