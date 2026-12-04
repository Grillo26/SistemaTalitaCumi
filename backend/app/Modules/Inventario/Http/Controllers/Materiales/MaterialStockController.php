<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Actions\Materiales\AjustarStockMaterialAction;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Http\Requests\Materiales\AjustarStockMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\IndexMovimientosStockRequest;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialResource;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialStockMovimientoResource;
use App\Modules\Inventario\Queries\Materiales\ListMovimientosStockQuery;
use App\Modules\Inventario\Support\MaterialAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;

/**
 * Stock del catálogo de materiales — módulo 10.2 (RF-005).
 */
final class MaterialStockController
{
    public function index(
        int $id,
        IndexMovimientosStockRequest $request,
        ListMovimientosStockQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $paginator = $query(
            materialId: $id,
            actorId: $user->id,
            hasGlobalScope: $user->can(BranchPermission::GLOBAL_SCOPE),
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 10),
        );

        return response()->json([
            'data' => MaterialStockMovimientoResource::collection($paginator->items())->resolve($request),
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
        AjustarStockMaterialRequest $request,
        AjustarStockMaterialAction $action,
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

        $stock = $resultado['resultado'];

        return response()->json([
            'data' => [
                'material' => (new MaterialResource($material))->resolve($request),
                'stock' => [
                    'sucursal_id' => $stock->sucursalId,
                    'stock_anterior' => $stock->stockAnterior,
                    'stock_nuevo' => $stock->stockNuevo,
                    'version' => $stock->version,
                    'movimiento_id' => $stock->movimientoId,
                ],
            ],
            'can' => MaterialAbilities::for($user),
        ]);
    }
}
