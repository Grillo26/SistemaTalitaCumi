<?php

namespace App\Modules\Inventario\Queries\Ventas;

use App\Models\User;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Listado y reporte de ventas de materiales (10.3/RF-007, RF-015).
 */
final class ListVentasQuery
{
    public const SORT = ['fecha_venta', 'total', 'estado', 'id'];

    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        string $sort = 'fecha_venta',
        string $direction = 'desc',
    ): LengthAwarePaginator {
        return $this->builder($filtros, $actor, $sort, $direction)
            ->with(['detalles.material', 'paciente', 'tutor', 'sucursal', 'pagos'])
            ->paginate(
                max(1, min($perPage, 50)),
                ['venta_material.*'],
                'page',
                max(1, $page),
            )
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, VentaMaterial>
     */
    public function todos(
        array $filtros,
        User $actor,
        string $sort = 'fecha_venta',
        string $direction = 'desc',
    ): Collection {
        return $this->builder($filtros, $actor, $sort, $direction)
            ->with(['detalles.material', 'paciente', 'tutor', 'sucursal', 'pagos'])
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function builder(
        array $filtros,
        User $actor,
        string $sort = 'fecha_venta',
        string $direction = 'desc',
    ): Builder {
        $query = VentaMaterial::query();
        $accesibles = $this->access->accesibles($actor->id);
        $sucursalId = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        if ($accesibles === [] || ($sucursalId !== null && ! in_array($sucursalId, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursalId !== null) {
            $query->where('venta_material.sucursal_id', $sucursalId);
        } else {
            $query->whereIn('venta_material.sucursal_id', $accesibles);
        }

        $sort = in_array($sort, self::SORT, true) ? $sort : 'fecha_venta';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->buscar($filtros['search'] ?? null)
            ->estado($filtros['estado'] ?? null)
            ->paciente(isset($filtros['paciente_id']) ? (int) $filtros['paciente_id'] : null)
            ->material(isset($filtros['material_id']) ? (int) $filtros['material_id'] : null)
            ->periodo($filtros['periodo_desde'] ?? null, $filtros['periodo_hasta'] ?? null)
            ->orderBy('venta_material.'.$sort, $direction)
            ->orderBy('venta_material.id', $direction);
    }
}
