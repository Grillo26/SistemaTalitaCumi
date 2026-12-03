<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;

/**
 * Snapshots de bitácora de una anulación (08.04/RF-009, RN-011, RNF-012).
 *
 * Sin nombres de pacientes. Las observaciones libres van en `bitacora.motivo`,
 * no en estos snapshots.
 */
final class AnulacionSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function anteriores(Pago $pago, EfectoAnulacion $efecto): array
    {
        return [
            'estado' => 'vigente',
            'numero_correlativo' => $pago->numero_correlativo,
            'numero_comprobante' => $pago->sucursal_codigo_snapshot.'-'.$pago->numero_correlativo,
            'paciente_id' => (int) $pago->paciente_id,
            'monto' => (string) $pago->monto,
            'medio_pago' => (string) $pago->medio_pago,
            'fecha_pago' => $pago->fecha_pago->toDateString(),
            'saldo_antes' => $efecto->saldoAntes,
            'monto_esperado' => $efecto->montoEsperado,
            'pagado_vigente' => $efecto->pagadoVigente,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function nuevos(PagoAnulacion $anulacion, EfectoAnulacion $efecto): array
    {
        return [
            'anulacion_id' => (int) $anulacion->id,
            'estado' => 'anulado',
            'paciente_id' => (int) $anulacion->paciente_id,
            'motivo_codigo' => $anulacion->motivo_codigo_snapshot,
            'motivo_nombre' => $anulacion->motivo_nombre_snapshot,
            'saldo_despues' => $efecto->saldoDespues,
            'fecha_imputacion' => $anulacion->fecha_imputacion->toDateString(),
            'es_ajuste' => (bool) $anulacion->es_ajuste,
            'caja_id' => $anulacion->caja_id,
            'caja_estado' => $anulacion->caja_estado_snapshot,
        ];
    }
}
