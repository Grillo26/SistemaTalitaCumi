<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Actions\Materiales\ActualizarPrecioMaterialAction;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Http\Requests\Materiales\IndexPreciosMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\UpdatePrecioMaterialRequest;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialPrecioHistorialResource;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialResource;
use App\Modules\Inventario\Queries\Materiales\ListPreciosMaterialQuery;
use App\Modules\Inventario\Support\MaterialAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;

/**
 * Precios del catálogo de materiales — módulo 10.2 (RF-004).
 */
final class MaterialPrecioController
{
    public function index(
        int $id,
        IndexPreciosMaterialRequest $request,
        ListPreciosMaterialQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $paginator = $query(
            materialId: $id,
            actorId: $user->id,
            hasGlobalScope: $user->can(BranchPermission::GLOBAL_SCOPE),
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 10),
        );

        return response()->json([
            'data' => MaterialPrecioHistorialResource::collection($paginator->items())->resolve($request),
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

    public function store(
        int $id,
        UpdatePrecioMaterialRequest $request,
        ActualizarPrecioMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $version = (int) $data['version'];
        unset($data['version']);

        $resultado = $action(
            $id,
            $data,
            $version,
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        $material = $resultado['material'];
        $material->setAttribute('tiene_ventas', $ventas->tieneVentas((int) $material->id));
        $material->setAttribute('ventas_count', $ventas->conteoVentas((int) $material->id));

        return response()->json([
            'data' => [
                'material' => (new MaterialResource($material))->resolve($request),
                'historial' => (new MaterialPrecioHistorialResource($resultado['historial']))->resolve($request),
            ],
            'can' => MaterialAbilities::for($user),
        ]);
    }
}
