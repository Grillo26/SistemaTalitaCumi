<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Listado paginado y exportable de artículos (10.1/RF-008).
 */
final class ListArticulosQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    public function __invoke(
        ?string $search,
        ?int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        bool $faltantes,
        int $page,
        int $perPage,
        string $sort,
        string $direction,
        int $actorId,
        bool $hasGlobalScope,
    ): LengthAwarePaginator {
        $page = max(1, $page);
        $perPage = max(1, min($perPage, 50));

        return $this->query(
            search: $search,
            sucursalId: $sucursalId,
            categoriaId: $categoriaId,
            estado: $estado,
            faltantes: $faltantes,
            sort: $sort,
            direction: $direction,
            actorId: $actorId,
            hasGlobalScope: $hasGlobalScope,
        )
            ->with(['sucursal', 'categoria'])
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();
    }

    /**
     * @return Collection<int, ArticuloInventario>
     */
    public function todos(
        ?string $search,
        ?int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        bool $faltantes,
        string $sort,
        string $direction,
        int $actorId,
        bool $hasGlobalScope,
    ): Collection {
        return $this->query(
            search: $search,
            sucursalId: $sucursalId,
            categoriaId: $categoriaId,
            estado: $estado,
            faltantes: $faltantes,
            sort: $sort,
            direction: $direction,
            actorId: $actorId,
            hasGlobalScope: $hasGlobalScope,
        )
            ->with(['sucursal', 'categoria'])
            ->get();
    }

    private function query(
        ?string $search,
        ?int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        bool $faltantes,
        string $sort,
        string $direction,
        int $actorId,
        bool $hasGlobalScope,
    ): Builder {
        $allowedSorts = ['nombre', 'cantidad', 'estado', 'ultimo_conteo', 'updated_at'];
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'nombre';
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $query = ArticuloInventario::query();

        if (! $hasGlobalScope) {
            $accessibleBranchIds = $this->access->accesibles($actorId);

            if ($accessibleBranchIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('sucursal_id', $accessibleBranchIds);
            }
        }

        if ($sucursalId !== null) {
            $query->where('sucursal_id', $sucursalId);
        }

        if ($categoriaId !== null) {
            $query->where('categoria_id', $categoriaId);
        }

        return $query
            ->buscar($search)
            ->estado($estado)
            ->faltantes($faltantes)
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction);
    }
}
