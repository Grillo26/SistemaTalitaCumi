<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Models\VentaMaterialDetalle;
use App\Modules\Pagos\Models\Pago;

/**
 * Snapshots de auditoría de ventas de materiales (10.3/RF-013).
 */
final class VentaMaterialSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function venta(VentaMaterial $venta): array
    {
        return [
            'id' => (int) $venta->id,
            'sucursal_id' => (int) $venta->sucursal_id,
            'paciente_id' => (int) $venta->paciente_id,
            'tutor_id' => (int) $venta->tutor_id,
            'comprador_nombre' => $venta->comprador_nombre,
            'total' => (string) $venta->total,
            'estado' => $venta->estado->value,
            'fecha_venta' => $venta->fecha_venta?->toDateString(),
            'grupo_pago_id' => $venta->grupo_pago_id,
            'usuario_id' => (int) $venta->usuario_id,
            'anulada_en' => $venta->anulada_en?->toIso8601String(),
            'anulada_por' => $venta->anulada_por === null ? null : (int) $venta->anulada_por,
            'motivo_anulacion' => $venta->motivo_anulacion,
            'observaciones_anulacion' => $venta->observaciones_anulacion,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detalle(VentaMaterialDetalle $detalle): array
    {
        return [
            'id' => (int) $detalle->id,
            'material_id' => (int) $detalle->material_id,
            'nombre_snapshot' => (string) $detalle->nombre_snapshot,
            'precio_unitario' => (string) $detalle->precio_unitario,
            'cantidad' => (int) $detalle->cantidad,
            'subtotal' => (string) $detalle->subtotal,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pago(Pago $pago): array
    {
        return [
            'id' => (int) $pago->id,
            'numero_correlativo' => (string) $pago->numero_correlativo,
            'monto' => (string) $pago->monto,
            'medio_pago' => (string) $pago->medio_pago,
            'fecha_pago' => $pago->fecha_pago?->toDateString(),
            'estado' => $pago->estado->value,
            'grupo_pago_id' => $pago->grupo_pago_id,
        ];
    }
}
