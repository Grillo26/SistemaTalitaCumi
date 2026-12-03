<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\CuotaPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;

/**
 * Presentación de planes de cuotas para la API (08.05/RF-007, RF-008).
 *
 * Montos como string decimal. `estado_efectivo` agrega `vencida`; el estado
 * persistido de la cuota es base.
 */
final class PlanCuotasPresenter
{
    /**
     * @param  array<string, bool>  $can
     * @return array<string, mixed>
     */
    public static function fila(PlanCuota $plan, string $hoy, array $can): array
    {
        $cuotas = $plan->relationLoaded('cuotas') ? $plan->cuotas : collect();
        $proximo = $cuotas
            ->filter(static fn (Cuota $cuota): bool => $cuota->estado !== EstadoCuota::ANULADA
                && $cuota->estado !== EstadoCuota::PAGADA)
            ->sortBy('fecha_vencimiento')
            ->first();

        $vencidas = $cuotas->filter(static function (Cuota $cuota) use ($hoy): bool {
            return CuotaEstadoRule::efectivo($cuota->estado, $cuota->fecha_vencimiento->toDateString(), $hoy) === 'vencida';
        })->count();
        $imputacionesHistoricas = self::tieneImputaciones($plan);

        return [
            'id' => (int) $plan->id,
            'tipo_entidad' => $plan->tipo_entidad,
            'entidad_id' => (int) $plan->entidad_id,
            'entidad_referencia' => $plan->entidad_referencia_snapshot,
            'sucursal_id' => (int) $plan->sucursal_id,
            'sucursal_codigo' => $plan->sucursal_codigo_snapshot,
            'sucursal_nombre' => $plan->sucursal_nombre_snapshot,
            'paciente_id' => (int) $plan->paciente_id,
            'paciente_codigo' => $plan->paciente_codigo_snapshot,
            'paciente_nombre' => $plan->paciente_nombre_snapshot,
            'tutor_id' => (int) $plan->tutor_id,
            'tutor_nombre' => $plan->tutor_nombre_snapshot,
            'monto_total' => (string) $plan->monto_total,
            'monto_pagado' => (string) $plan->monto_pagado,
            'monto_anulado' => (string) $plan->monto_anulado,
            'saldo_pendiente' => (string) $plan->saldo_pendiente,
            'estado' => $plan->estado->value,
            'estado_label' => $plan->estado->label(),
            'version' => (int) $plan->version,
            'cuotas_cantidad' => $cuotas->count(),
            'cuotas_pendientes' => $cuotas->filter(static fn (Cuota $cuota): bool => in_array(
                $cuota->estado,
                [EstadoCuota::PENDIENTE, EstadoCuota::PARCIAL],
                true,
            ))->count(),
            'cuotas_vencidas' => $vencidas,
            'imputaciones_historicas' => $imputacionesHistoricas,
            'proximo_vencimiento' => $proximo?->fecha_vencimiento->toDateString(),
            'creado_por' => (int) $plan->creado_por,
            'created_at' => $plan->created_at?->toIso8601String(),
            'anulado_en' => $plan->anulado_en?->toIso8601String(),
            'motivo_anulacion' => $plan->motivo_anulacion,
            'can' => $can + [
                'editar' => ($can['edit'] ?? false)
                    && $plan->estado === EstadoPlanCuotas::ACTIVO
                    && ! $imputacionesHistoricas
                    && bccomp((string) $plan->monto_pagado, '0', 2) === 0,
                'anular' => ($can['annul'] ?? false) && $plan->estado === EstadoPlanCuotas::ACTIVO,
                'registrar_pago' => ($can['register_payment'] ?? false)
                    && $plan->estado === EstadoPlanCuotas::ACTIVO
                    && bccomp((string) $plan->saldo_pendiente, '0', 2) > 0,
            ],
        ];
    }

    private static function tieneImputaciones(PlanCuota $plan): bool
    {
        if (array_key_exists('cuota_pagos_count', $plan->getAttributes())) {
            return (int) $plan->getAttribute('cuota_pagos_count') > 0;
        }

        if (! $plan->relationLoaded('cuotas')) {
            return false;
        }

        return $plan->cuotas->contains(
            static fn (Cuota $cuota): bool => $cuota->relationLoaded('cuotaPagos')
                && $cuota->cuotaPagos->isNotEmpty(),
        );
    }

    /**
     * @param  array<string, bool>  $can
     * @return array<string, mixed>
     */
    public static function detalle(PlanCuota $plan, string $hoy, array $can): array
    {
        $planActivo = $plan->estado === EstadoPlanCuotas::ACTIVO;

        return self::fila($plan, $hoy, $can) + [
            'cuotas' => $plan->relationLoaded('cuotas')
                ? $plan->cuotas->map(static fn (Cuota $cuota): array => self::cuota($cuota, $hoy, $can, $planActivo))->values()->all()
                : [],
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
            'numero_comprobante' => $pago->sucursal_codigo_snapshot.'-'.$pago->numero_correlativo,
            'fecha_pago' => $pago->fecha_pago->toDateString(),
            'monto' => (string) $pago->monto,
            'medio_pago' => (string) $pago->medio_pago,
            'referencia_pago' => $pago->referencia_pago,
            'estado' => $pago->estado->value,
            'estado_label' => $pago->estado->label(),
        ];
    }

    /**
     * @param  array<string, bool>  $can
     * @return array<string, mixed>
     */
    public static function cuota(Cuota $cuota, string $hoy, array $can, bool $planActivo = true): array
    {
        $estadoEfectivo = CuotaEstadoRule::efectivo(
            $cuota->estado,
            $cuota->fecha_vencimiento->toDateString(),
            $hoy,
        );
        $puedePagar = ($can['register_payment'] ?? false)
            && $planActivo
            && $estadoEfectivo !== EstadoCuota::ANULADA->value
            && $estadoEfectivo !== EstadoCuota::PAGADA->value
            && bccomp((string) $cuota->monto_pagado, (string) $cuota->monto, 2) < 0;

        return [
            'id' => (int) $cuota->id,
            'numero' => (int) $cuota->numero,
            'monto' => (string) $cuota->monto,
            'monto_pagado' => (string) $cuota->monto_pagado,
            'saldo' => bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2),
            'fecha_vencimiento' => $cuota->fecha_vencimiento->toDateString(),
            'estado' => $cuota->estado->value,
            'estado_efectivo' => $estadoEfectivo,
            'estado_label' => CuotaEstadoRule::label($estadoEfectivo),
            'dias_para_vencer' => CuotaEstadoRule::diasParaVencer($cuota->fecha_vencimiento->toDateString(), $hoy),
            'motivo_anulacion' => $cuota->motivo_anulacion,
            'anulada_en' => $cuota->anulada_en?->toIso8601String(),
            'puede_pagar' => $puedePagar,
            'puede_anular' => ($can['annul_quota'] ?? false)
                && $planActivo
                && $cuota->estado !== EstadoCuota::ANULADA
                && bccomp((string) $cuota->monto_pagado, '0', 2) === 0,
            'cuota_pagos' => $cuota->relationLoaded('cuotaPagos')
                ? $cuota->cuotaPagos->map(static fn (CuotaPago $cuotaPago): array => [
                    'id' => (int) $cuotaPago->id,
                    'pago_id' => (int) $cuotaPago->pago_id,
                    'monto' => (string) $cuotaPago->monto,
                    'estado' => $cuotaPago->estado->value,
                    'estado_label' => $cuotaPago->estado->label(),
                    'pago' => $cuotaPago->pago === null ? null : [
                        'id' => (int) $cuotaPago->pago->id,
                        'numero_comprobante' => $cuotaPago->pago->sucursal_codigo_snapshot.'-'.$cuotaPago->pago->numero_correlativo,
                        'fecha_pago' => $cuotaPago->pago->fecha_pago->toDateString(),
                        'monto' => (string) $cuotaPago->pago->monto,
                        'medio_pago' => (string) $cuotaPago->pago->medio_pago,
                        'estado' => $cuotaPago->pago->estado->value,
                    ],
                ])->values()->all()
                : [],
        ];
    }
}
