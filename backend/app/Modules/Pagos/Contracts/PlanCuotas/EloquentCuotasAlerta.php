<?php

namespace App\Modules\Pagos\Contracts\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;
use Carbon\CarbonImmutable;

/**
 * Implementación de `CuotasAlertaContract` para 9.2 (08.05/RF-009).
 *
 * No aplica permisos ni audita: 9.2 es responsable de su alcance y de su
 * propia bitácora. Solo lee planes activos y cuotas con saldo.
 */
final class EloquentCuotasAlerta implements CuotasAlertaContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @return list<CuotaAlertaItem>
     */
    public function alertas(
        array $sucursalIds,
        string $hoy,
        int $dias,
        ?string $estado = null,
    ): array {
        if ($sucursalIds === []) {
            return [];
        }

        $limite = CarbonImmutable::parse($hoy)->addDays(max(0, $dias))->toDateString();

        $query = Cuota::query()
            ->select(['cuota.*'])
            ->join('plan_cuotas', 'plan_cuotas.id', '=', 'cuota.plan_cuotas_id')
            ->with('plan')
            ->whereIn('plan_cuotas.sucursal_id', $sucursalIds)
            ->where('plan_cuotas.estado', 'activo')
            ->whereIn('cuota.estado', [EstadoCuota::PENDIENTE->value, EstadoCuota::PARCIAL->value])
            ->whereColumn('cuota.monto_pagado', '<', 'cuota.monto')
            ->whereDate('cuota.fecha_vencimiento', '<=', $limite);

        if ($estado === 'vencida') {
            $query->whereDate('cuota.fecha_vencimiento', '<', $hoy);
        } elseif ($estado === 'por_vencer') {
            $query->whereDate('cuota.fecha_vencimiento', '>=', $hoy);
        }

        return $query
            ->orderBy('cuota.fecha_vencimiento')
            ->orderBy('cuota.numero')
            ->get()
            ->map(function (Cuota $cuota) use ($hoy): CuotaAlertaItem {
                $plan = $cuota->plan;
                $fecha = $cuota->fecha_vencimiento->toDateString();
                $derivado = $fecha < $hoy ? 'vencida' : 'por_vencer';

                return new CuotaAlertaItem(
                    cuotaId: (int) $cuota->id,
                    planId: (int) $plan->id,
                    sucursalId: (int) $plan->sucursal_id,
                    pacienteId: (int) $plan->paciente_id,
                    pacienteNombre: $plan->paciente_nombre_snapshot,
                    pacienteCodigo: $plan->paciente_codigo_snapshot,
                    tutorId: (int) $plan->tutor_id,
                    tutorNombre: $plan->tutor_nombre_snapshot,
                    entidadReferencia: $plan->entidad_referencia_snapshot,
                    numero: (int) $cuota->numero,
                    monto: (string) $cuota->monto,
                    montoPagado: (string) $cuota->monto_pagado,
                    saldo: bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2),
                    fechaVencimiento: $fecha,
                    diasParaVencer: CuotaEstadoRule::diasParaVencer($fecha, $hoy),
                    estado: $derivado,
                    tipoEntidad: (string) $plan->tipo_entidad,
                    entidadId: (int) $plan->entidad_id,
                );
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<array{tipo:string, id:int}>  $entidades
     * @return array<string, bool>
     */
    public function planesActivos(array $entidades): array
    {
        $tipos = [];
        $ids = [];
        $buscadas = [];

        foreach ($entidades as $entidad) {
            $tipo = (string) ($entidad['tipo'] ?? '');
            $id = (int) ($entidad['id'] ?? 0);

            if ($id <= 0 || ! in_array($tipo, ['inscripcion_sala', 'paquete_sesiones'], true)) {
                continue;
            }

            $tipos[$tipo] = true;
            $ids[$id] = true;
            $buscadas[$tipo.':'.$id] = true;
        }

        if ($buscadas === []) {
            return [];
        }

        $planes = PlanCuota::query()
            ->where('estado', 'activo')
            ->whereIn('tipo_entidad', array_keys($tipos))
            ->whereIn('entidad_id', array_keys($ids))
            ->get(['tipo_entidad', 'entidad_id']);

        $resultado = [];

        foreach ($planes as $plan) {
            $clave = (string) $plan->tipo_entidad.':'.(int) $plan->entidad_id;

            if (isset($buscadas[$clave])) {
                $resultado[$clave] = true;
            }
        }

        return $resultado;
    }
}
