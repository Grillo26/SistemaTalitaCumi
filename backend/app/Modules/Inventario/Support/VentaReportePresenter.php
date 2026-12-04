<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\VentaMaterial;

/**
 * Presentación de ventas para reportes y exportaciones (10.3/RF-015).
 */
final class VentaReportePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function venta(VentaMaterial $venta): array
    {
        $pago = $venta->pagos
            ->sortByDesc('id')
            ->first(static fn ($pago): bool => $pago->estado->value === 'vigente')
            ?? $venta->pagos->sortByDesc('id')->first();

        return [
            'id' => (int) $venta->id,
            'fecha_venta' => $venta->fecha_venta?->toDateString(),
            'sucursal' => (string) ($venta->sucursal?->nombre ?? ''),
            'paciente' => (string) ($venta->paciente?->nombre_completo ?? ''),
            'tutor' => (string) ($venta->tutor?->nombre_completo ?? ''),
            'comprador' => (string) ($venta->comprador_nombre ?? ''),
            'estado' => $venta->estado->value,
            'estado_label' => $venta->estado->label(),
            'medio_pago' => $pago === null ? '' : (string) $pago->medio_pago,
            'referencia_pago' => $pago?->referencia_pago,
            'total' => self::importe((string) $venta->total),
            'total_numero' => (string) $venta->total,
            'items' => $venta->detalles
                ->map(static fn ($detalle): array => [
                    'material' => (string) $detalle->nombre_snapshot,
                    'cantidad' => (int) $detalle->cantidad,
                    'precio' => self::importe((string) $detalle->precio_unitario),
                    'precio_numero' => (string) $detalle->precio_unitario,
                    'subtotal' => self::importe((string) $detalle->subtotal),
                    'subtotal_numero' => (string) $detalle->subtotal,
                ])
                ->values()
                ->all(),
        ];
    }

    public static function importe(string $valor): string
    {
        $normalizado = bcadd($valor, '0', 2);
        [$entero, $decimales] = array_pad(explode('.', $normalizado, 2), 2, '00');
        $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $entero) ?? $entero;

        return 'Bs. '.$entero.','.str_pad($decimales, 2, '0');
    }
}
