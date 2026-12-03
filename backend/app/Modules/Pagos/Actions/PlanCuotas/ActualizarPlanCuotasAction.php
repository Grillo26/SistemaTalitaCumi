<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pacientes\Contracts\TutorDirectoryContract;
use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasActualizado;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasConPagosException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasEstadoInvalidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasNoEncontradoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSinSaldoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasTutorRequeridoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasVersionConflictoException;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\CuotaPago;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Models\SecuenciaPago;
use App\Modules\Pagos\Queries\PlanCuotas\SaldoEntidadPagableQuery;
use App\Modules\Pagos\Rules\PlanCuotas\PlanCuotasRule;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * [08.05/RF-012, RF-014, RN-006, CA-007]
 *
 * Modifica un plan solo si no tiene pagos imputados y está activo. Reemplaza
 * las cuotas y valida la suma contra el saldo actual de la entidad. El lock de
 * `secuencia_pago` va antes que el del plan para no cruzarse con pagos.
 */
final class ActualizarPlanCuotasAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly TutorDirectoryContract $tutores,
        private readonly SaldoEntidadPagableQuery $saldos,
        private readonly PlanCuotasSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $id, array $data, User $actor, ?string $ip = null): PlanCuota
    {
        $accesibles = $this->access->accesibles($actor->id);
        $planInicial = $accesibles === []
            ? null
            : PlanCuota::query()->porSucursales($accesibles)->whereKey($id)->first();

        if ($planInicial === null) {
            throw new PlanCuotasNoEncontradoException;
        }

        $version = (int) ($data['version'] ?? 0);

        if ($version !== (int) $planInicial->version) {
            throw new PlanCuotasVersionConflictoException((int) $planInicial->version);
        }

        $tipo = TipoEntidadPago::from($planInicial->tipo_entidad);
        $sucursalId = (int) $planInicial->sucursal_id;

        return DB::transaction(function () use ($id, $data, $actor, $ip, $tipo, $sucursalId, $version): PlanCuota {
            SecuenciaPago::query()->insertOrIgnore([
                'sucursal_id' => $sucursalId,
                'ultimo_numero' => 0,
            ]);
            SecuenciaPago::query()
                ->whereKey($sucursalId)
                ->lockForUpdate()
                ->firstOrFail();

            $plan = PlanCuota::query()
                ->porSucursales([$sucursalId])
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

            $conPagos = CuotaPago::query()
                ->whereHas('cuota', static fn ($query) => $query->where('plan_cuotas_id', $plan->id))
                ->exists();

            if ($conPagos) {
                throw new PlanCuotasConPagosException;
            }

            $saldoActual = ($this->saldos)($tipo, (int) $plan->entidad_id);

            if (bccomp($saldoActual->saldo, '0', 2) <= 0) {
                throw new PlanCuotasSinSaldoException;
            }

            $cuotasNuevas = PlanCuotasRule::normalizar(
                is_array($data['cuotas'] ?? null) ? $data['cuotas'] : [],
                $this->settings->maxCuotas(),
                $saldoActual->saldo,
            );

            $tutor = $this->tutores->tutorPrincipal((int) $plan->paciente_id);

            if ($tutor === null) {
                throw new PlanCuotasTutorRequeridoException;
            }

            $anteriores = [
                'plan' => PlanCuotasSnapshot::plan($plan),
                'cuotas' => $plan->cuotas
                    ->map(static fn (Cuota $cuota): array => PlanCuotasSnapshot::cuota($cuota))
                    ->values()
                    ->all(),
            ];

            Cuota::query()->where('cuota.plan_cuotas_id', $plan->id)->delete();

            $creadas = [];

            foreach ($cuotasNuevas as $datosCuota) {
                $creadas[] = Cuota::query()->create([
                    'plan_cuotas_id' => $plan->id,
                    'numero' => $datosCuota['numero'],
                    'monto' => $datosCuota['monto'],
                    'monto_pagado' => '0.00',
                    'fecha_vencimiento' => $datosCuota['fecha_vencimiento'],
                    'estado' => EstadoCuota::PENDIENTE->value,
                ]);
            }

            $plan->forceFill([
                'tutor_id' => $tutor->id,
                'tutor_nombre_snapshot' => $tutor->nombreCompleto,
                'monto_total' => $saldoActual->saldo,
                'monto_pagado' => '0.00',
                'monto_anulado' => '0.00',
                'saldo_pendiente' => $saldoActual->saldo,
                'estado' => EstadoPlanCuotas::ACTIVO->value,
                'version' => $version + 1,
            ])->save();

            $plan->load('cuotas');

            event(new PlanCuotasActualizado(
                plan: $plan,
                anteriores: $anteriores,
                cuotas: $creadas,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $plan;
        });
    }
}
