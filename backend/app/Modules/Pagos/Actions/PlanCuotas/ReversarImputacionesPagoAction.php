<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoCuotaPago;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Events\PlanCuotas\CuotaPagoReversado;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\CuotaPago;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * [08.05/RN-008, RF-014; 08.04/RF-004, RN-008]
 *
 * Revierte las imputaciones de un pago anulado: marca `cuota_pago` como
 * anulada, recalcula las cuotas afectadas y los totales del plan. Se ejecuta
 * dentro de la transacción de 08.04; si la auditoría falla, el pago no se
 * anula.
 */
final class ReversarImputacionesPagoAction
{
    /**
     * @return array{planes: list<PlanCuota>, cuotas: list<Cuota>}
     */
    public function __invoke(int $pagoId, int $actorId, string $motivo, ?string $ip = null): array
    {
        return DB::transaction(function () use ($pagoId, $actorId, $motivo, $ip): array {
            $imputaciones = CuotaPago::query()
                ->where('cuota_pago.pago_id', $pagoId)
                ->where('cuota_pago.estado', EstadoCuotaPago::VIGENTE->value)
                ->with(['cuota', 'pago'])
                ->lockForUpdate()
                ->get();

            if ($imputaciones->isEmpty()) {
                return ['planes' => [], 'cuotas' => []];
            }

            $planIds = $imputaciones
                ->map(static fn (CuotaPago $imputacion): int => (int) $imputacion->cuota->plan_cuotas_id)
                ->unique()
                ->values()
                ->all();

            $planes = PlanCuota::query()
                ->whereIn('plan_cuotas.id', $planIds)
                ->orderBy('plan_cuotas.id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $anuladoEn = CarbonImmutable::now('UTC');
            $cuotasAfectadas = [];

            foreach ($imputaciones as $imputacion) {
                /** @var CuotaPago $imputacion */
                $imputacion->forceFill([
                    'estado' => EstadoCuotaPago::ANULADO->value,
                    'anulado_en' => $anuladoEn,
                    'anulado_por' => $actorId,
                    'motivo_anulacion' => $motivo,
                ])->save();
            }

            foreach ($imputaciones->pluck('cuota')->unique('id') as $cuota) {
                /** @var Cuota $cuota */
                $pagado = $this->pagadoCuota((int) $cuota->id);
                $estado = CuotaEstadoRule::base(
                    (string) $cuota->monto,
                    $pagado,
                    $cuota->estado === EstadoCuota::ANULADA,
                );

                $cuota->forceFill([
                    'monto_pagado' => $pagado,
                    'estado' => $estado->value,
                ])->save();

                $cuotasAfectadas[] = $cuota;
            }

            $planesAfectados = [];

            foreach ($planes as $plan) {
                /** @var PlanCuota $plan */
                $plan->load('cuotas');
                $pagado = '0.00';
                $anulado = '0.00';
                $saldo = '0.00';

                foreach ($plan->cuotas as $cuota) {
                    $pagado = bcadd($pagado, (string) $cuota->monto_pagado, 2);

                    if ($cuota->estado === EstadoCuota::ANULADA) {
                        $anulado = bcadd(
                            $anulado,
                            bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2),
                            2,
                        );
                    } else {
                        $saldo = bcadd(
                            $saldo,
                            bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2),
                            2,
                        );
                    }
                }

                $estado = $plan->estado === EstadoPlanCuotas::ANULADO
                    ? EstadoPlanCuotas::ANULADO
                    : (bccomp($saldo, '0', 2) === 0 ? EstadoPlanCuotas::COMPLETADO : EstadoPlanCuotas::ACTIVO);

                $plan->forceFill([
                    'monto_pagado' => $pagado,
                    'monto_anulado' => $anulado,
                    'saldo_pendiente' => $saldo,
                    'estado' => $estado->value,
                    'version' => (int) $plan->version + 1,
                ])->save();

                $plan->load('cuotas');
                $planesAfectados[] = $plan;
            }

            foreach ($imputaciones as $imputacion) {
                /** @var CuotaPago $imputacion */
                $plan = $planes->get((int) $imputacion->cuota->plan_cuotas_id);

                if ($plan === null || $imputacion->pago === null) {
                    continue;
                }

                event(new CuotaPagoReversado(
                    plan: $plan,
                    cuota: $imputacion->cuota,
                    pago: $imputacion->pago,
                    monto: (string) $imputacion->monto,
                    motivo: $motivo,
                    actorId: $actorId,
                    ip: $ip,
                ));
            }

            return ['planes' => $planesAfectados, 'cuotas' => $cuotasAfectadas];
        });
    }

    private function pagadoCuota(int $cuotaId): string
    {
        $total = '0.00';

        $montos = CuotaPago::query()
            ->where('cuota_pago.cuota_id', $cuotaId)
            ->where('cuota_pago.estado', EstadoCuotaPago::VIGENTE->value)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $total = bcadd($total, (string) $monto, 2);
        }

        return $total;
    }
}
