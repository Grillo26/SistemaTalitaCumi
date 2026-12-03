<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasAnulado;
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
 * [08.05/RN-006, RF-014, CU-01 FE-02]
 *
 * Anula el plan completo. Las cuotas pagadas se conservan; las pendientes o
 * parciales se anulan y su parte impaga deja de estar planificada. Los pagos
 * ya imputados no se devuelven; la entidad conserva su saldo derivado. Un
 * nuevo plan puede cubrir el saldo restante.
 */
final class AnularPlanCuotasAction
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $id, array $data, User $actor, ?string $ip = null): PlanCuota
    {
        $motivo = trim((string) ($data['motivo'] ?? ''));

        if ($motivo === '') {
            throw new PlanCuotasMotivoRequeridoException;
        }

        $version = (int) ($data['version'] ?? 0);
        $accesibles = $this->access->accesibles($actor->id);
        $planInicial = $accesibles === []
            ? null
            : PlanCuota::query()->porSucursales($accesibles)->whereKey($id)->first();

        if ($planInicial === null) {
            throw new PlanCuotasNoEncontradoException;
        }

        if ($version !== (int) $planInicial->version) {
            throw new PlanCuotasVersionConflictoException((int) $planInicial->version);
        }

        return DB::transaction(function () use ($id, $motivo, $version, $actor, $ip): PlanCuota {
            $plan = PlanCuota::query()
                ->porSucursales($this->access->accesibles($actor->id))
                ->with('cuotas')
                ->whereKey($id)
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

            $anuladoEn = CarbonImmutable::now('UTC');
            $saldo = (string) $plan->saldo_pendiente;
            $montoAnulado = (string) $plan->monto_anulado;

            foreach ($plan->cuotas as $cuota) {
                /** @var Cuota $cuota */
                if ($cuota->estado === EstadoCuota::ANULADA) {
                    continue;
                }

                $noPagado = bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2);

                if (bccomp($noPagado, '0', 2) <= 0) {
                    continue;
                }

                if (bccomp($saldo, $noPagado, 2) < 0) {
                    throw new PlanCuotasSaldoInconsistenteException;
                }

                $saldo = bcsub($saldo, $noPagado, 2);
                $montoAnulado = bcadd($montoAnulado, $noPagado, 2);

                $cuota->forceFill([
                    'estado' => EstadoCuota::ANULADA->value,
                    'motivo_anulacion' => $motivo,
                    'anulada_en' => $anuladoEn,
                    'anulada_por' => $actor->id,
                ])->save();
            }

            if (bccomp($saldo, '0', 2) !== 0) {
                throw new PlanCuotasSaldoInconsistenteException;
            }

            $plan->forceFill([
                'monto_anulado' => $montoAnulado,
                'saldo_pendiente' => '0.00',
                'estado' => EstadoPlanCuotas::ANULADO->value,
                'anulado_en' => $anuladoEn,
                'anulado_por' => $actor->id,
                'motivo_anulacion' => $motivo,
                'version' => $version + 1,
            ])->save();

            $plan->load('cuotas');

            event(new PlanCuotasAnulado(
                plan: $plan,
                cuotas: $plan->cuotas->all(),
                motivo: $motivo,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $plan;
        });
    }
}
