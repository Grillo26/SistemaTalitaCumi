<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Modules\Pagos\Models\Comprobante;

/**
 * Presentación JSON de comprobantes. El contenido completo solo va en el detalle.
 */
final class ComprobantePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function resumen(Comprobante $comprobante, bool $originalEntregado, int $reimpresiones): array
    {
        $contenido = (array) $comprobante->contenido;

        return [
            'id' => (int) $comprobante->id,
            'tipo' => $comprobante->tipo->value,
            'tipo_label' => $comprobante->tipo->label(),
            'pago_id' => (int) $comprobante->pago_id,
            'comprobante_origen_id' => $comprobante->comprobante_origen_id === null
                ? null
                : (int) $comprobante->comprobante_origen_id,
            'sucursal_id' => (int) $comprobante->sucursal_id,
            'sucursal_codigo' => (string) ($contenido['sucursal']['codigo'] ?? ''),
            'sucursal_nombre' => (string) ($contenido['sucursal']['nombre'] ?? ''),
            'paciente_nombre' => (string) ($contenido['paciente']['nombre'] ?? ''),
            'numero_correlativo' => $comprobante->numero_correlativo,
            'numero_visible' => $comprobante->numero_visible,
            'fecha_emision' => $comprobante->fecha_emision?->toIso8601String(),
            'monto' => (string) ($contenido['monto']['valor'] ?? '0.00'),
            'monto_texto' => (string) ($contenido['monto']['texto'] ?? ''),
            'medio_pago' => (string) ($contenido['medio']['codigo'] ?? ''),
            'estado_pago' => $comprobante->pago?->estado->value,
            'anulado' => $comprobante->pago?->estado->value === 'anulado',
            'original_entregado' => $originalEntregado,
            'reimpresiones' => $reimpresiones,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detalle(Comprobante $comprobante, bool $originalEntregado, int $reimpresiones): array
    {
        return self::resumen($comprobante, $originalEntregado, $reimpresiones) + [
            'contenido' => $comprobante->contenido,
            'usuario_emision_id' => (int) $comprobante->usuario_emision_id,
            'created_at' => $comprobante->created_at?->toIso8601String(),
        ];
    }
}
