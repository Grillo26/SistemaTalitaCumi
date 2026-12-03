<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pacientes\Contracts\PatientDirectoryContract;
use App\Modules\Pacientes\Contracts\TutorDirectoryContract;
use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasCreado;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasEntidadInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasNoEncontradoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSinSaldoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasTutorRequeridoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasYaExisteException;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Models\SecuenciaPago;
use App\Modules\Pagos\Queries\PlanCuotas\SaldoEntidadPagableQuery;
use App\Modules\Pagos\Rules\PlanCuotas\PlanCuotasRule;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use Illuminate\Support\Facades\DB;

/**
 * [08.05/RF-001, RF-002, RF-003, RF-015, RN-001, RN-002, RN-003, RN-010,
 * CU-01, CA-001, CA-002, CA-010]
 *
 * Crea el plan y sus cuotas en una transacción, con el mismo lock de
 * `secuencia_pago` de 08.01 para que un pago concurrente no cambie el saldo
 * entre la validación y la inserción. El unique parcial de plan activo es el
 * respaldo de concurrencia.
 */
final class CrearPlanCuotasAction
{
    public function __construct(
        private readonly SaldoEntidadPagableQuery $saldos,
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
        private readonly PatientDirectoryContract $pacientes,
        private readonly TutorDirectoryContract $tutores,
        private readonly PlanCuotasSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, User $actor, ?string $ip = null): PlanCuota
    {
        $tipo = TipoEntidadPago::tryFrom((string) ($data['tipo_entidad'] ?? ''));

        if ($tipo === null || ! in_array($tipo, [TipoEntidadPago::INSCRIPCION_SALA, TipoEntidadPago::PAQUETE_SESIONES], true)) {
            throw new PlanCuotasEntidadInvalidaException;
        }

        $entidadId = (int) ($data['entidad_id'] ?? 0);
        $saldo = ($this->saldos)($tipo, $entidadId);

        if (! $this->access->puedeAcceder($actor->id, $saldo->entidad->sucursalId)) {
            throw new PlanCuotasNoEncontradoException;
        }

        $this->branches->asegurarActiva($saldo->entidad->sucursalId);

        $tutor = $this->tutores->tutorPrincipal($saldo->entidad->pacienteId);

        if ($tutor === null) {
            throw new PlanCuotasTutorRequeridoException;
        }

        $paciente = $this->pacientes->resumen($saldo->entidad->pacienteId);

        return DB::transaction(function () use ($data, $actor, $ip, $tipo, $entidadId, $saldo, $tutor, $paciente): PlanCuota {
            SecuenciaPago::query()->insertOrIgnore([
                'sucursal_id' => $saldo->entidad->sucursalId,
                'ultimo_numero' => 0,
            ]);
            SecuenciaPago::query()
                ->whereKey($saldo->entidad->sucursalId)
                ->lockForUpdate()
                ->firstOrFail();

            $saldoActual = ($this->saldos)($tipo, $entidadId);

            if (bccomp($saldoActual->saldo, '0', 2) <= 0) {
                throw new PlanCuotasSinSaldoException;
            }

            $existente = PlanCuota::query()
                ->where('plan_cuotas.tipo_entidad', $tipo->value)
                ->where('plan_cuotas.entidad_id', $entidadId)
                ->where('plan_cuotas.estado', EstadoPlanCuotas::ACTIVO->value)
                ->first();

            if ($existente !== null) {
                throw new PlanCuotasYaExisteException((int) $existente->id);
            }

            $cuotas = PlanCuotasRule::normalizar(
                is_array($data['cuotas'] ?? null) ? $data['cuotas'] : [],
                $this->settings->maxCuotas(),
                $saldoActual->saldo,
            );

            $plan = PlanCuota::query()->create([
                'tipo_entidad' => $tipo->value,
                'entidad_id' => $entidadId,
                'entidad_referencia_snapshot' => $saldoActual->entidad->referencia,
                'sucursal_id' => $saldoActual->entidad->sucursalId,
                'sucursal_codigo_snapshot' => $saldoActual->entidad->sucursalCodigo,
                'sucursal_nombre_snapshot' => $saldoActual->entidad->sucursalNombre,
                'paciente_id' => $saldoActual->entidad->pacienteId,
                'paciente_codigo_snapshot' => $paciente->codigo,
                'paciente_nombre_snapshot' => $saldoActual->entidad->pacienteNombre,
                'tutor_id' => $tutor->id,
                'tutor_nombre_snapshot' => $tutor->nombreCompleto,
                'monto_total' => $saldoActual->saldo,
                'monto_pagado' => '0.00',
                'monto_anulado' => '0.00',
                'saldo_pendiente' => $saldoActual->saldo,
                'estado' => EstadoPlanCuotas::ACTIVO->value,
                'version' => 1,
                'creado_por' => $actor->id,
            ]);

            $creadas = [];

            foreach ($cuotas as $datosCuota) {
                $creadas[] = Cuota::query()->create([
                    'plan_cuotas_id' => $plan->id,
                    'numero' => $datosCuota['numero'],
                    'monto' => $datosCuota['monto'],
                    'monto_pagado' => '0.00',
                    'fecha_vencimiento' => $datosCuota['fecha_vencimiento'],
                    'estado' => EstadoCuota::PENDIENTE->value,
                ]);
            }

            event(new PlanCuotasCreado(
                plan: $plan,
                cuotas: $creadas,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $plan->load('cuotas');
        });
    }
}
