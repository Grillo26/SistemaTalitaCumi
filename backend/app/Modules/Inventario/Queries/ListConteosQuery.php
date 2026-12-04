<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Models\ConteoInventario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Historial de conteos de un artículo (10.1/RF-005, RF-009).
 */
final class ListConteosQuery
{
    public function __construct(private readonly GetArticuloQuery $getArticulo) {}

    public function __invoke(
        int $articuloId,
        int $actorId,
        bool $hasGlobalScope,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        ($this->getArticulo)($articuloId, $actorId, $hasGlobalScope);

        return ConteoInventario::query()
            ->with('usuario')
            ->where('articulo_id', $articuloId)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(max(1, min($perPage, 50)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }

    /**
     * @return Collection<int, ConteoInventario>
     */
    public function todos(int $articuloId, int $actorId, bool $hasGlobalScope): Collection
    {
        ($this->getArticulo)($articuloId, $actorId, $hasGlobalScope);

        return ConteoInventario::query()
            ->with('usuario')
            ->where('articulo_id', $articuloId)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();
    }
}
