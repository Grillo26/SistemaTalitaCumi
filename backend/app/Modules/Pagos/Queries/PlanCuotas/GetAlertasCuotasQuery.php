<?php

namespace App\Modules\Pagos\Queries\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pacientes\Contracts\TutorDirectoryContract;
use App\Modules\Pacientes\Exceptions\TutorNotFoundException;
use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;
use App\Modules\Pagos\Support\PagoPermission;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Cuotas por vencer y vencidas (08.05/RF-009, CU-03, CA-005, CA-006).
 *
 * La ventana se toma de `dias_alerta_vencimiento` (01.03). El acceso se
 * audita con `AuditRecorderContract` y es fail-closed.
 */
final class GetAlertasCuotasQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly TutorDirectoryContract $tutores,
        private readonly PlanCuotasSettings $settings,
        private readonly AuditRecorderContract $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{paginador: LengthAwarePaginator, dias: int, hoy: string}
     */
    public function __invoke(
        User $actor,
        array $filtros,
        int $page = 1,
        int $perPage = 20,
        ?string $ip = null,
    ): array {
        $perPage = max(1, min($perPage, 50));
        $hoy = $this->settings->hoy();
        $dias = $this->settings->diasAlerta();
        $limite = CarbonImmutable::parse($hoy)->addDays($dias)->toDateString();
        $accesibles = $this->access->accesibles($actor->id);
        $sucursal = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;
        $estado = (string) ($filtros['estado'] ?? 'todas');

        $query = Cuota::query()
            ->select(['cuota.*'])
            ->join('plan_cuotas', 'plan_cuotas.id', '=', 'cuota.plan_cuotas_id')
            ->with('plan')
            ->whereIn('cuota.estado', [EstadoCuota::PENDIENTE->value, EstadoCuota::PARCIAL->value])
            ->whereColumn('cuota.monto_pagado', '<', 'cuota.monto')
            ->whereDate('cuota.fecha_vencimiento', '<=', $limite)
            ->where('plan_cuotas.estado', 'activo');

        if ($accesibles === [] || ($sucursal !== null && ! in_array($sucursal, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursal !== null) {
            $query->where('plan_cuotas.sucursal_id', $sucursal);
        } else {
            $query->whereIn('plan_cuotas.sucursal_id', $accesibles);
        }

        if ($estado === 'vencida') {
            $query->whereDate('cuota.fecha_vencimiento', '<', $hoy);
        } elseif ($estado === 'por_vencer') {
            $query->whereDate('cuota.fecha_vencimiento', '>=', $hoy);
        }

        $paginador = $query
            ->orderBy('cuota.fecha_vencimiento')
            ->orderBy('cuota.numero')
            ->paginate($perPage, ['cuota.*'], 'page', max(1, $page))
            ->withQueryString();

        $paginador->getCollection()->transform(function (Cuota $cuota) use ($actor, $hoy): array {
            /** @var PlanCuota $plan */
            $plan = $cuota->plan;
            $efectivo = $cuota->fecha_vencimiento->toDateString() < $hoy ? 'vencida' : 'por_vencer';
            $telefono = null;

            if ($actor->can('tutor.ver_contacto')) {
                try {
                    $telefono = $this->tutores->resumen((int) $plan->tutor_id)->telefono;
                } catch (TutorNotFoundException) {
                    $telefono = null;
                }
            }

            return [
                'cuota_id' => (int) $cuota->id,
                'plan_id' => (int) $plan->id,
                'numero' => (int) $cuota->numero,
                'sucursal_id' => (int) $plan->sucursal_id,
                'sucursal_nombre' => $plan->sucursal_nombre_snapshot,
                'paciente_id' => (int) $plan->paciente_id,
                'paciente_codigo' => $plan->paciente_codigo_snapshot,
                'paciente_nombre' => $plan->paciente_nombre_snapshot,
                'tutor_id' => (int) $plan->tutor_id,
                'tutor_nombre' => $plan->tutor_nombre_snapshot,
                'telefono' => $telefono,
                'entidad_referencia' => $plan->entidad_referencia_snapshot,
                'monto' => (string) $cuota->monto,
                'monto_pagado' => (string) $cuota->monto_pagado,
                'saldo' => bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2),
                'fecha_vencimiento' => $cuota->fecha_vencimiento->toDateString(),
                'dias_para_vencer' => CuotaEstadoRule::diasParaVencer($cuota->fecha_vencimiento->toDateString(), $hoy),
                'estado' => $efectivo,
                'estado_label' => $efectivo === 'vencida' ? 'Vencida' : 'Por vencer',
                'puede_pagar' => $actor->can(PagoPermission::REGISTER),
            ];
        });

        $this->audit->registrarConsultaSensible(
            entidad: 'cuota_alerta',
            entidadId: 0,
            sucursalId: $sucursal,
            contexto: [
                'estado' => $estado,
                'dias' => $dias,
                'cantidad' => $paginador->total(),
            ],
            usuarioId: $actor->id,
            ip: $ip,
        );

        return [
            'paginador' => $paginador,
            'dias' => $dias,
            'hoy' => $hoy,
        ];
    }
}
