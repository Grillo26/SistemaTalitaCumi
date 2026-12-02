<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\PagoSnapshot;
use Illuminate\Support\Collection;

/**
 * Presentación de la anulación para la API (08.04/RF-012, RF-016).
 *
 * Montos como string decimal; fechas ISO/UTC en `anulado_en` y DATE en las
 * fechas de pago/imputación. No incluye datos clínicos.
 */
final class AnulacionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function motivo(MotivoAnulacion $motivo): array
    {
        return [
            'id' => (int) $motivo->id,
            'codigo' => $motivo->codigo,
            'nombre' => $motivo->nombre,
            'requiere_observacion' => (bool) $motivo->requiere_observacion,
            'orden' => (int) $motivo->orden,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function fila(PagoAnulacion $anulacion): array
    {
        $pago = $anulacion->pago;
        $comprobante = $anulacion->comprobanteAnulacion;

        return [
            'id' => (int) $anulacion->id,
            'pago_id' => (int) $anulacion->pago_id,
            'sucursal_id' => (int) $anulacion->sucursal_id,
            'pago' => $pago === null ? null : self::pagoResumen($pago),
            'paciente_id' => (int) $anulacion->paciente_id,
            'paciente_codigo' => $anulacion->paciente_codigo_snapshot,
            'paciente_nombre' => $pago?->paciente_nombre_snapshot,
            'motivo_id' => (int) $anulacion->motivo_id,
            'motivo_codigo' => $anulacion->motivo_codigo_snapshot,
            'motivo_nombre' => $anulacion->motivo_nombre_snapshot,
            'observaciones' => $anulacion->observaciones,
            'usuario_id' => (int) $anulacion->usuario_id,
            'usuario_nombre' => $anulacion->usuario_nombre_snapshot,
            'anulado_en' => $anulacion->anulado_en?->toIso8601String(),
            'saldo_antes' => (string) $anulacion->saldo_antes,
            'saldo_despues' => (string) $anulacion->saldo_despues,
            'fecha_imputacion' => $anulacion->fecha_imputacion->toDateString(),
            'es_ajuste' => (bool) $anulacion->es_ajuste,
            'caja_id' => $anulacion->caja_id === null ? null : (int) $anulacion->caja_id,
            'caja_estado' => $anulacion->caja_estado_snapshot,
            'caja_estado_label' => EstadoCajaDia::tryFrom($anulacion->caja_estado_snapshot)?->label() ?? 'Sin caja',
            'comprobante_anulacion_id' => $comprobante?->id,
            'comprobante_anulacion_numero' => $comprobante?->numero_visible,
            'grupo_pago_id' => $pago?->grupo_pago_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pagoResumen(Pago $pago): array
    {
        return [
            'id' => (int) $pago->id,
            'numero_correlativo' => $pago->numero_correlativo,
            'numero_comprobante' => PagoSnapshot::numeroComprobante($pago),
            'sucursal_id' => (int) $pago->sucursal_id,
            'sucursal_codigo' => $pago->sucursal_codigo_snapshot,
            'sucursal_nombre' => $pago->sucursal_nombre_snapshot,
            'paciente_id' => (int) $pago->paciente_id,
            'paciente_nombre' => $pago->paciente_nombre_snapshot,
            'fecha_pago' => $pago->fecha_pago->toDateString(),
            'monto' => (string) $pago->monto,
            'medio_pago' => (string) $pago->medio_pago,
            'referencia_pago' => $pago->referencia_pago,
            'grupo_pago_id' => $pago->grupo_pago_id,
            'estado' => $pago->estado->value,
            'estado_label' => $pago->estado->label(),
        ];
    }

    /**
     * @param  Collection<int, Pago>  $pagos
     * @return list<array<string, mixed>>
     */
    public static function grupo(Collection $pagos): array
    {
        return $pagos
            ->map(static fn (Pago $pago): array => [
                'id' => (int) $pago->id,
                'numero_comprobante' => PagoSnapshot::numeroComprobante($pago),
                'monto' => (string) $pago->monto,
                'medio_pago' => (string) $pago->medio_pago,
                'estado' => $pago->estado->value,
                'estado_label' => $pago->estado->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function comprobante(Comprobante $comprobante): array
    {
        return [
            'id' => (int) $comprobante->id,
            'tipo' => $comprobante->tipo->value,
            'numero_visible' => $comprobante->numero_visible,
            'fecha_emision' => $comprobante->fecha_emision?->toIso8601String(),
        ];
    }
}
