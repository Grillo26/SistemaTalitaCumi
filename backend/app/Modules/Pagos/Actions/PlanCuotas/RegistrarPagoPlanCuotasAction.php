<?php

namespace App\Modules\Pagos\Actions\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Actions\RegistrarPagoAction;
use App\Modules\Pagos\Enums\EstadoCuotaPago;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Events\PlanCuotas\CuotaPagoImputado;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaPagoIdempotenciaConflictoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasEstadoInvalidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasNoEncontradoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSaldoInconsistenteException;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\CuotaPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaPagoRule;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * [08.05/RF-005, RF-006, RF-007, RF-014, RN-004, CU-02, FA-01, CA-003,
 * CA-004]
 *
 * Registra el pago con la Action de 08.01 dentro de la misma transacción y
 * luego imputa a las cuotas. Si la imputación o su bitácora fallan, el pago,
 * el comprobante y la caja se revierten. El orden de locks es
 * `secuencia_pago` (08.01) -> plan.
 */
final class RegistrarPagoPlanCuotasAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly RegistrarPagoAction $pagos,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $planId, array $data, User $actor, ?string $ip = null): PlanCuotasPagoResultado
    {
        $accesibles = $this->access->accesibles($actor->id);
        $planInicial = $accesibles === []
            ? null
            : PlanCuota::query()->porSucursales($accesibles)->whereKey($planId)->first();

        if ($planInicial === null) {
            throw new PlanCuotasNoEncontradoException;
        }

        return DB::transaction(function () use ($planId, $data, $actor, $ip, $accesibles, $planInicial): PlanCuotasPagoResultado {
            $resultado = ($this->pagos)(
                [
                    'tipo_entidad' => $planInicial->tipo_entidad,
                    'entidad_id' => (int) $planInicial->entidad_id,
                    'clave_idempotencia' => (string) $data['clave_idempotencia'],
                    'fecha_pago' => $data['fecha_pago'] ?? null,
                    'motivo_fecha_futura' => $data['motivo_fecha_futura'] ?? null,
                    'tutor_id' => $data['tutor_id'] ?? $planInicial->tutor_id,
                    'lineas' => [[
                        'medio_pago' => (string) $data['medio_pago'],
                        'monto' => (string) $data['monto'],
                        'referencia' => $data['referencia'] ?? null,
                    ]],
                ],
                $actor,
                $ip,
            );

            $pago = $resultado->pagos->first();

            if ($pago === null) {
                throw new LogicException('El pago del plan no devolvió una línea.');
            }

            $plan = PlanCuota::query()
                ->porSucursales($accesibles)
                ->with('cuotas')
                ->whereKey($planId)
                ->lockForUpdate()
                ->first();

            if ($plan === null) {
                throw new PlanCuotasNoEncontradoException;
            }

            if ($resultado->replay) {
                $this->assertImputacionesReplay($pago, $data);
                $plan->load('cuotas');

                return new PlanCuotasPagoResultado($plan, $pago, true);
            }

            if ($plan->estado !== EstadoPlanCuotas::ACTIVO) {
                throw new PlanCuotasEstadoInvalidoException($plan->estado->value);
            }

            $imputaciones = CuotaPagoRule::normalizar(
                is_array($data['imputaciones'] ?? null) ? $data['imputaciones'] : [],
                $plan->cuotas,
                (string) $data['monto'],
            );

            $totalImputado = '0.00';

            foreach ($imputaciones as $imputacion) {
                /** @var Cuota $cuota */
                $cuota = $imputacion['cuota'];
                $monto = $imputacion['monto'];
                $totalImputado = bcadd($totalImputado, $monto, 2);

                CuotaPago::query()->create([
                    'cuota_id' => $cuota->id,
                    'pago_id' => $pago->id,
                    'monto' => $monto,
                    'estado' => EstadoCuotaPago::VIGENTE->value,
                ]);

                $nuevoPagado = bcadd((string) $cuota->monto_pagado, $monto, 2);
                $estado = CuotaEstadoRule::base((string) $cuota->monto, $nuevoPagado);

                $cuota->forceFill([
                    'monto_pagado' => $nuevoPagado,
                    'estado' => $estado->value,
                ])->save();
            }

            if (bccomp((string) $plan->saldo_pendiente, $totalImputado, 2) < 0) {
                throw new PlanCuotasSaldoInconsistenteException;
            }

            $saldo = bcsub((string) $plan->saldo_pendiente, $totalImputado, 2);

            $plan->forceFill([
                'monto_pagado' => bcadd((string) $plan->monto_pagado, $totalImputado, 2),
                'saldo_pendiente' => $saldo,
                'estado' => bccomp($saldo, '0', 2) === 0
                    ? EstadoPlanCuotas::COMPLETADO->value
                    : EstadoPlanCuotas::ACTIVO->value,
                'version' => (int) $plan->version + 1,
            ])->save();

            $plan->load('cuotas');

            foreach ($imputaciones as $imputacion) {
                event(new CuotaPagoImputado(
                    plan: $plan,
                    cuota: $imputacion['cuota'],
                    pago: $pago,
                    monto: $imputacion['monto'],
                    actorId: (int) $actor->id,
                    ip: $ip,
                ));
            }

            return new PlanCuotasPagoResultado($plan, $pago, false);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertImputacionesReplay(Pago $pago, array $data): void
    {
        $existentes = CuotaPago::query()
            ->where('cuota_pago.pago_id', $pago->id)
            ->where('cuota_pago.estado', EstadoCuotaPago::VIGENTE->value)
            ->get()
            ->mapWithKeys(static fn (CuotaPago $imputacion): array => [
                (int) $imputacion->cuota_id => (string) $imputacion->monto,
            ])
            ->all();

        $solicitadas = [];

        foreach (is_array($data['imputaciones'] ?? null) ? $data['imputaciones'] : [] as $imputacion) {
            $cuotaId = (int) (is_array($imputacion) ? ($imputacion['cuota_id'] ?? 0) : 0);
            $monto = bcadd((string) (is_array($imputacion) ? ($imputacion['monto'] ?? '0') : '0'), '0', 2);
            $solicitadas[$cuotaId] = $monto;
        }

        ksort($existentes);
        ksort($solicitadas);

        if ($existentes !== $solicitadas) {
            throw new CuotaPagoIdempotenciaConflictoException;
        }
    }
}
