<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Models\MaterialDidactico;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Listado paginado del catálogo con stock de una sucursal (10.2/RF-008).
 */
final class ListMaterialesQuery
{
    public function __invoke(
        ?string $search,
        int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        ?string $stockFiltro,
        int $page,
        int $perPage,
        string $sort,
        string $direction,
    ): LengthAwarePaginator {
        return $this->query(
            search: $search,
            sucursalId: $sucursalId,
            categoriaId: $categoriaId,
            estado: $estado,
            stockFiltro: $stockFiltro,
            sort: $sort,
            direction: $direction,
        )
            ->paginate(max(1, min($perPage, 50)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }

    /**
     * @return Collection<int, MaterialDidactico>
     */
    public function todos(
        ?string $search,
        int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        ?string $stockFiltro,
        string $sort,
        string $direction,
    ): Collection {
        return $this->query(
            search: $search,
            sucursalId: $sucursalId,
            categoriaId: $categoriaId,
            estado: $estado,
            stockFiltro: $stockFiltro,
            sort: $sort,
            direction: $direction,
        )->get();
    }

    private function query(
        ?string $search,
        int $sucursalId,
        ?int $categoriaId,
        ?string $estado,
        ?string $stockFiltro,
        string $sort,
        string $direction,
    ): Builder {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['nombre', 'precio', 'stock_actual', 'stock_minimo', 'activo', 'updated_at'];
        $sort = in_array($sort, $allowedSort, true) ? $sort : 'nombre';

        $query = MaterialDidactico::query()
            ->with('categoria')
            ->leftJoin('material_stock_sucursal as stock', function ($join) use ($sucursalId): void {
                $join->on('stock.material_id', '=', 'material_didactico.id')
                    ->where('stock.sucursal_id', '=', $sucursalId);
            })
            ->select('material_didactico.*')
            ->selectRaw('coalesce(stock.stock, 0) as stock_actual')
            ->selectRaw('stock.version as stock_version')
            ->buscar($search)
            ->categoria($categoriaId)
            ->estado($estado);

        match ($stockFiltro) {
            'bajo' => $query->whereRaw('coalesce(stock.stock, 0) < material_didactico.stock_minimo'),
            'sin_stock' => $query->whereRaw('coalesce(stock.stock, 0) = 0'),
            default => $query,
        };

        $orderColumn = $sort === 'stock_actual'
            ? 'coalesce(stock.stock, 0)'
            : 'material_didactico.'.$sort;

        return $query
            ->orderByRaw($orderColumn.' '.$direction)
            ->orderBy('material_didactico.id', $direction);
    }
}
