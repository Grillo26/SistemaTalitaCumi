<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Events\PlanCuotas\CuotaAnulada;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaConPagosException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaNoEncontradaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaYaAnuladaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasEstadoInvalidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasMotivoRequeridoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasNoEncontradoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSaldoInconsistenteException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasVersionConflictoException;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * [08.05/RF-010, RF-011, RF-014, RN-007, RN-008, CA-008]
 *
 * Anula una cuota sin pagos imputados y recalcula el saldo del plan. No
 * devuelve dinero ni modifica el saldo de la entidad.
 */
final class AnularCuotaAction
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $planId, int $cuotaId, array $data, User $actor, ?string $ip = null): PlanCuota
    {
        $motivo = trim((string) ($data['motivo'] ?? ''));

        if ($motivo === '') {
            throw new PlanCuotasMotivoRequeridoException;
        }

        $version = (int) ($data['version'] ?? 0);
        $accesibles = $this->access->accesibles($actor->id);
        $planInicial = $accesibles === []
            ? null
            : PlanCuota::query()->porSucursales($accesibles)->whereKey($planId)->first();

        if ($planInicial === null) {
            throw new PlanCuotasNoEncontradoException;
        }

        if ($version !== (int) $planInicial->version) {
            throw new PlanCuotasVersionConflictoException((int) $planInicial->version);
        }

        return DB::transaction(function () use ($planId, $cuotaId, $motivo, $version, $actor, $ip): PlanCuota {
            $plan = PlanCuota::query()
                ->porSucursales($this->access->accesibles($actor->id))
                ->with('cuotas')
                ->whereKey($planId)
                ->lockForUpdate()
                ->first();

            if ($plan === null) {
                throw new PlanCuotasNoEncontradoException;
            }

            if ((int) $plan->version !== $version) {
                throw new PlanCuotasVersionConflictoException((int) $plan->version);
            }

            if ($plan->estado !== EstadoPlanCuotas::ACTIVO) {
                throw new PlanCuotasEstadoInvalidoException($plan->estado->value);
            }

            $cuota = Cuota::query()
                ->where('cuota.plan_cuotas_id', $plan->id)
                ->whereKey($cuotaId)
                ->lockForUpdate()
                ->first();

            if ($cuota === null) {
                throw new CuotaNoEncontradaException;
            }

            if ($cuota->estado === EstadoCuota::ANULADA) {
                throw new CuotaYaAnuladaException;
            }

            if (bccomp((string) $cuota->monto_pagado, '0', 2) > 0) {
                throw new CuotaConPagosException;
            }

            $montoNoPagado = bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2);

            if (bccomp((string) $plan->saldo_pendiente, $montoNoPagado, 2) < 0) {
                throw new PlanCuotasSaldoInconsistenteException;
            }

            $anuladoEn = CarbonImmutable::now('UTC');

            $cuota->forceFill([
                'estado' => EstadoCuota::ANULADA->value,
                'motivo_anulacion' => $motivo,
                'anulada_en' => $anuladoEn,
                'anulada_por' => $actor->id,
            ])->save();

            $saldo = bcsub((string) $plan->saldo_pendiente, $montoNoPagado, 2);

            $plan->forceFill([
                'monto_anulado' => bcadd((string) $plan->monto_anulado, $montoNoPagado, 2),
                'saldo_pendiente' => $saldo,
                'estado' => bccomp($saldo, '0', 2) === 0
                    ? EstadoPlanCuotas::COMPLETADO->value
                    : EstadoPlanCuotas::ACTIVO->value,
                'version' => $version + 1,
            ])->save();

            $plan->load('cuotas');

            event(new CuotaAnulada(
                plan: $plan,
                cuota: $cuota,
                motivo: $motivo,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $plan;
        });
    }
}
