<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Models\CajaGasto;
use App\Modules\Pagos\Models\CajaGastoMotivo;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\PagoSnapshot;

/**
 * Presentación de caja para la API (08.03). Montos como string decimal, sin
 * datos de pacientes en el acta ni en los listados de caja.
 */
final class CajaPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function fila(Caja $caja): array
    {
        return [
            'id' => (int) $caja->id,
            'sucursal_id' => (int) $caja->sucursal_id,
            'fecha' => $caja->fecha->toDateString(),
            'monto_inicial' => (string) $caja->monto_inicial,
            'monto_contado' => $caja->monto_contado === null ? null : (string) $caja->monto_contado,
            'diferencia' => $caja->diferencia === null ? null : (string) $caja->diferencia,
            'estado' => $caja->estado->value,
            'estado_label' => $caja->estado->label(),
            'version' => (int) $caja->version,
            'abierta_por' => (int) $caja->abierta_por,
            'cerrada_por' => $caja->cerrada_por === null ? null : (int) $caja->cerrada_por,
            'abierta_en' => $caja->abierta_en?->toIso8601String(),
            'cerrada_en' => $caja->cerrada_en?->toIso8601String(),
            'reabierta_por' => $caja->reabierta_por === null ? null : (int) $caja->reabierta_por,
            'reabierta_en' => $caja->reabierta_en?->toIso8601String(),
            'reapertura_motivo' => $caja->reapertura_motivo,
            'observaciones' => $caja->observaciones,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function gasto(CajaGasto $gasto): array
    {
        return [
            'id' => (int) $gasto->id,
            'caja_id' => (int) $gasto->caja_id,
            'motivo_codigo' => $gasto->motivo_codigo,
            'motivo' => $gasto->motivo,
            'monto' => (string) $gasto->monto,
            'comprobante' => $gasto->comprobante,
            'sin_respaldo' => $gasto->comprobante === null || trim((string) $gasto->comprobante) === '',
            'estado' => $gasto->estado->value,
            'estado_label' => $gasto->estado->label(),
            'usuario_id' => (int) $gasto->usuario_id,
            'anulado_en' => $gasto->anulado_en?->toIso8601String(),
            'anulado_por' => $gasto->anulado_por === null ? null : (int) $gasto->anulado_por,
            'motivo_anulacion' => $gasto->motivo_anulacion,
            'created_at' => $gasto->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pago(Pago $pago): array
    {
        return [
            'id' => (int) $pago->id,
            'numero_correlativo' => $pago->numero_correlativo,
            'numero_comprobante' => PagoSnapshot::numeroComprobante($pago),
            'fecha_pago' => $pago->fecha_pago->toDateString(),
            'monto' => (string) $pago->monto,
            'medio_pago' => $pago->medio_pago,
            'referencia_pago' => $pago->referencia_pago,
            'estado' => $pago->estado->value,
            'estado_label' => $pago->estado->label(),
            'anulado_en' => $pago->anulado_en?->toIso8601String(),
            'motivo_anulacion' => $pago->motivo_anulacion,
            'anulacion_id' => $pago->getAttribute('anulacion_id') === null ? null : (int) $pago->getAttribute('anulacion_id'),
            'fecha_imputacion' => $pago->getAttribute('anulacion_fecha_imputacion'),
            'es_ajuste' => (bool) $pago->getAttribute('anulacion_es_ajuste'),
        ];
    }

    /**
     * Ajuste por anulación visible en la caja, sin datos de pacientes.
     *
     * @return array<string, mixed>
     */
    public static function ajuste(PagoAnulacion $anulacion): array
    {
        return [
            'id' => (int) $anulacion->id,
            'pago_id' => (int) $anulacion->pago_id,
            'numero_comprobante' => $anulacion->pago === null
                ? null
                : $anulacion->pago->sucursal_codigo_snapshot.'-'.$anulacion->pago->numero_correlativo,
            'fecha_pago' => $anulacion->pago?->fecha_pago->toDateString(),
            'monto' => $anulacion->pago === null ? null : (string) $anulacion->pago->monto,
            'medio_pago' => $anulacion->pago?->medio_pago,
            'motivo_codigo' => $anulacion->motivo_codigo_snapshot,
            'motivo' => $anulacion->motivo_nombre_snapshot,
            'usuario' => $anulacion->usuario_nombre_snapshot,
            'anulado_en' => $anulacion->anulado_en?->toIso8601String(),
            'fecha_imputacion' => $anulacion->fecha_imputacion->toDateString(),
            'es_ajuste' => (bool) $anulacion->es_ajuste,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cierre(CajaCierre $cierre): array
    {
        $reemplazado = $cierre->relationLoaded('reemplazadoPor')
            ? $cierre->reemplazadoPor !== null
            : $cierre->reemplazadoPor()->exists();

        $entregas = $cierre->relationLoaded('entregas') ? $cierre->entregas : null;
        $contenido = is_array($cierre->contenido) ? $cierre->contenido : [];
        $totales = is_array($contenido['totales'] ?? null) ? $contenido['totales'] : [];

        return [
            'id' => (int) $cierre->id,
            'caja_id' => (int) $cierre->caja_id,
            'version' => (int) $cierre->version,
            'reemplaza_a_id' => $cierre->reemplaza_a_id === null ? null : (int) $cierre->reemplaza_a_id,
            'sucursal_id' => (int) $cierre->sucursal_id,
            'sucursal_codigo' => $cierre->sucursal?->codigo,
            'sucursal_nombre' => $cierre->sucursal?->nombre,
            'fecha' => $cierre->fecha->toDateString(),
            'monto_inicial' => (string) $cierre->monto_inicial,
            'efectivo_bruto' => (string) $cierre->efectivo_bruto,
            'efectivo_anulado' => (string) $cierre->efectivo_anulado,
            'qr_bruto' => (string) $cierre->qr_bruto,
            'qr_anulado' => (string) $cierre->qr_anulado,
            'gastos_total' => (string) $cierre->gastos_total,
            'esperado_efectivo' => (string) $cierre->esperado_efectivo,
            'monto_contado' => (string) $cierre->monto_contado,
            'diferencia' => (string) $cierre->diferencia,
            'efectivo_ajustes' => $totales['efectivo_ajustes'] ?? '0.00',
            'qr_ajustes' => $totales['qr_ajustes'] ?? '0.00',
            'anulaciones_total' => $totales['anulaciones_total'] ?? '0.00',
            'ajustes_total' => $totales['ajustes_total'] ?? '0.00',
            'anulaciones_cantidad' => $totales['anulaciones_cantidad'] ?? 0,
            'ajustes_cantidad' => $totales['ajustes_cantidad'] ?? 0,
            'ajustes_anulacion' => $contenido['ajustes_anulacion'] ?? [],
            'observaciones' => $cierre->observaciones,
            'estado' => $reemplazado ? 'reemplazado' : 'vigente',
            'estado_label' => $reemplazado ? 'Reemplazado' : 'Vigente',
            'reemplazado' => $reemplazado,
            'reemplazado_por_id' => $reemplazado && $cierre->relationLoaded('reemplazadoPor')
                ? (int) $cierre->reemplazadoPor->id
                : null,
            'cerrado_por' => (int) $cierre->cerrado_por,
            'cerrado_en' => $cierre->cerrado_en?->toIso8601String(),
            'acta_original_entregada' => $entregas === null
                ? $cierre->entregas()->where('tipo', 'original')->exists()
                : $entregas->contains(static fn ($entrega): bool => $entrega->tipo->value === 'original'),
            'reimpresiones' => $entregas === null
                ? $cierre->entregas()->where('tipo', 'reimpresion')->count()
                : $entregas->filter(static fn ($entrega): bool => $entrega->tipo->value === 'reimpresion')->count(),
            'created_at' => $cierre->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function motivo(CajaGastoMotivo $motivo): array
    {
        return [
            'codigo' => $motivo->codigo,
            'nombre' => $motivo->nombre,
            'orden' => (int) $motivo->orden,
        ];
    }
}
