<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;

/**
 * Categorías y sucursales para los selectores del inventario (10.1/RF-012).
 */
final class GetInventarioOpcionesQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
    ) {}

    /**
     * @return array{categorias: list<array<string, mixed>>, sucursales: list<array<string, mixed>>}
     */
    public function __invoke(int $actorId): array
    {
        $categorias = CategoriaInventario::query()
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static fn (CategoriaInventario $categoria): array => [
                'id' => (int) $categoria->id,
                'nombre' => (string) $categoria->nombre,
                'activo' => (bool) $categoria->activo,
            ])
            ->values()
            ->all();

        $branchIds = $this->access->accesibles($actorId);
        $sucursales = [];

        foreach ($this->branches->resumenes($branchIds) as $branch) {
            $sucursales[] = $branch->toArray();
        }

        return [
            'categorias' => $categorias,
            'sucursales' => $sucursales,
        ];
    }
}
