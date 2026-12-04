<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Actions\Materiales\ActualizarMaterialAction;
use App\Modules\Inventario\Actions\Materiales\CrearMaterialAction;
use App\Modules\Inventario\Actions\Materiales\RechazarEliminacionMaterialAction;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Http\Requests\Materiales\IndexMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\StoreMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\UpdateMaterialRequest;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialResource;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Queries\Materiales\GetMaterialesResumenQuery;
use App\Modules\Inventario\Queries\Materiales\GetMaterialQuery;
use App\Modules\Inventario\Queries\Materiales\ListMaterialesQuery;
use App\Modules\Inventario\Support\MaterialAbilities;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catálogo de materiales didácticos — módulo 10.2.
 *
 * RF-001, RF-003, RF-006, RF-008, RF-009, RF-010 y RF-012.
 */
final class MaterialController
{
    public function index(
        IndexMaterialRequest $request,
        ListMaterialesQuery $query,
        GetMaterialesResumenQuery $resumenQuery,
        MaterialBranchScope $branchScope,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $hasGlobalScope = $user->can(BranchPermission::GLOBAL_SCOPE);

        $sucursalId = $branchScope->seleccionar(
            $user->id,
            isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            $hasGlobalScope,
        );

        $paginator = $query(
            search: $data['search'] ?? null,
            sucursalId: $sucursalId,
            categoriaId: isset($data['categoria_id']) ? (int) $data['categoria_id'] : null,
            estado: $data['estado'] ?? null,
            stockFiltro: $data['stock'] ?? null,
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 15),
            sort: (string) ($data['sort'] ?? 'nombre'),
            direction: (string) ($data['direction'] ?? 'asc'),
        );

        $materiales = $paginator->items();
        $ids = array_map(static fn ($material): int => (int) $material->id, $materiales);
        $ventasMap = $ventas->tieneVentasEn($ids);

        foreach ($materiales as $material) {
            $material->setAttribute('tiene_ventas', $ventasMap[$material->id] ?? false);
        }

        return response()->json([
            'data' => MaterialResource::collection($materiales)->resolve($request),
            'resumen' => $resumenQuery($sucursalId),
            'sucursal_id' => $sucursalId,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function show(
        int $id,
        Request $request,
        GetMaterialQuery $query,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $material = $query($id, $user->id, $user->can(BranchPermission::GLOBAL_SCOPE));
        $this->setVentas($material, $ventas);

        return response()->json([
            'data' => (new MaterialResource($material))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function store(
        StoreMaterialRequest $request,
        CrearMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $material = $action(
            $request->validated(),
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );
        $this->setVentas($material, $ventas);

        return response()->json([
            'data' => (new MaterialResource($material))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ], 201);
    }

    public function update(
        int $id,
        UpdateMaterialRequest $request,
        ActualizarMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $version = (int) $data['version'];
        unset($data['version']);

        $material = $action(
            $id,
            $data,
            $version,
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );
        $this->setVentas($material, $ventas);

        return response()->json([
            'data' => (new MaterialResource($material))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function destroy(int $id, RechazarEliminacionMaterialAction $action): never
    {
        $action($id);
    }

    private function setVentas(MaterialDidactico $material, MaterialVentasUsageContract $ventas): void
    {
        $material->setAttribute('tiene_ventas', $ventas->tieneVentas((int) $material->id));
        $material->setAttribute('ventas_count', $ventas->conteoVentas((int) $material->id));
    }
}
