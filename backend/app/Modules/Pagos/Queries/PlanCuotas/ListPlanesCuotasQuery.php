<?php

namespace App\Modules\Pagos\Queries\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Models\PlanCuota;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Listado de planes de cuotas (08.05/RF-013, RF-015, RNF-009).
 */
final class ListPlanesCuotasQuery
{
    public const SORT_PERMITIDOS = ['created_at', 'monto_total', 'saldo_pendiente', 'estado'];

    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{paginador: LengthAwarePaginator, resumen: array<string, mixed>}
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        string $sort = 'created_at',
        string $direction = 'desc',
    ): array {
        $perPage = max(1, min($perPage, 50));

        $paginador = $this->builder($filtros, $actor, $sort, $direction)
            ->paginate($perPage, ['plan_cuotas.*'], 'page', max(1, $page))
            ->withQueryString();

        return [
            'paginador' => $paginador,
            'resumen' => $this->resumen($filtros, $actor),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function builder(
        array $filtros,
        User $actor,
        string $sort = 'created_at',
        string $direction = 'desc',
    ): Builder {
        $query = PlanCuota::query()->with('cuotas')->withCount('cuotaPagos');

        $accesibles = $this->access->accesibles($actor->id);
        $sucursal = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        if ($accesibles === [] || ($sucursal !== null && ! in_array($sucursal, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursal !== null) {
            $query->where('plan_cuotas.sucursal_id', $sucursal);
        } else {
            $query->porSucursales($accesibles);
        }

        if (! empty($filtros['paciente_id'])) {
            $query->where('plan_cuotas.paciente_id', (int) $filtros['paciente_id']);
        }

        if (! empty($filtros['paciente'])) {
            $paciente = trim((string) $filtros['paciente']);
            $query->where('plan_cuotas.paciente_nombre_snapshot', 'like', '%'.$paciente.'%');
        }

        if (! empty($filtros['estado'])) {
            $query->where('plan_cuotas.estado', (string) $filtros['estado']);
        }

        if (! empty($filtros['tipo_entidad'])) {
            $query->where('plan_cuotas.tipo_entidad', (string) $filtros['tipo_entidad']);
        }

        if (! empty($filtros['entidad_id'])) {
            $query->where('plan_cuotas.entidad_id', (int) $filtros['entidad_id']);
        }

        $sort = in_array($sort, self::SORT_PERMITIDOS, true) ? $sort : 'created_at';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy('plan_cuotas.'.$sort, $direction)
            ->orderBy('plan_cuotas.id', $direction);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function resumen(array $filtros, User $actor): array
    {
        $base = $this->builder($filtros, $actor);

        $cantidad = (clone $base)->reorder()->count('plan_cuotas.id');
        $montoTotal = $this->decimal((clone $base)->reorder()->sum('plan_cuotas.monto_total'));
        $montoPagado = $this->decimal((clone $base)->reorder()->sum('plan_cuotas.monto_pagado'));
        $saldo = $this->decimal((clone $base)->reorder()->sum('plan_cuotas.saldo_pendiente'));
        $activos = (clone $base)
            ->reorder()
            ->where('plan_cuotas.estado', 'activo')
            ->count('plan_cuotas.id');

        return [
            'cantidad' => $cantidad,
            'monto_total' => $montoTotal,
            'monto_pagado' => $montoPagado,
            'saldo_pendiente' => $saldo,
            'planes_activos' => $activos,
        ];
    }

    private function decimal(mixed $valor): string
    {
        return bcadd((string) ($valor ?? '0'), '0', 2);
    }
}
