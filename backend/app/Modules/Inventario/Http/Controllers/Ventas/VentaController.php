<?php

namespace App\Modules\Inventario\Http\Controllers\Ventas;

use App\Models\User;
use App\Modules\Inventario\Actions\Ventas\RechazarEliminacionVentaAction;
use App\Modules\Inventario\Actions\Ventas\RegistrarVentaMaterialAction;
use App\Modules\Inventario\Http\Requests\Ventas\IndexVentaRequest;
use App\Modules\Inventario\Http\Requests\Ventas\StoreVentaRequest;
use App\Modules\Inventario\Http\Resources\Ventas\VentaMaterialResource;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Queries\Ventas\GetVentaQuery;
use App\Modules\Inventario\Queries\Ventas\GetVentasOpcionesQuery;
use App\Modules\Inventario\Queries\Ventas\GetVentasResumenQuery;
use App\Modules\Inventario\Queries\Ventas\ListVentasQuery;
use App\Modules\Inventario\Support\VentaAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Venta de materiales y control de stock — módulo 10.3.
 *
 * RF-001, RF-002, RF-003, RF-004, RF-006, RF-007, RF-008, RF-010, RF-011,
 * RF-014 y RF-016.
 */
final class VentaController
{
    public function index(
        IndexVentaRequest $request,
        ListVentasQuery $query,
        GetVentasResumenQuery $resumenQuery,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $filtros = $request->validated();

        $paginator = $query(
            $filtros,
            $user,
            (int) ($filtros['page'] ?? 1),
            (int) ($filtros['per_page'] ?? 20),
            (string) ($filtros['sort'] ?? 'fecha_venta'),
            (string) ($filtros['direction'] ?? 'desc'),
        );

        return response()->json([
            'data' => VentaMaterialResource::collection($paginator->items())->resolve($request),
            'resumen' => $resumenQuery($filtros, $user),
            'sucursal_id' => isset($filtros['sucursal_id']) ? (int) $filtros['sucursal_id'] : null,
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
            'can' => VentaAbilities::for($user),
        ]);
    }

    public function show(
        int $id,
        Request $request,
        GetVentaQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $venta = $query($id, $user->id, $user->can(BranchPermission::GLOBAL_SCOPE));

        return response()->json([
            'data' => (new VentaMaterialResource($venta))->resolve($request),
            'can' => VentaAbilities::for($user),
        ]);
    }

    public function store(
        StoreVentaRequest $request,
        RegistrarVentaMaterialAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $resultado = $action(
            $request->validated(),
            $user,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        /** @var VentaMaterial $venta */
        $venta = $resultado['venta'];

        return response()->json([
            'data' => (new VentaMaterialResource($venta))->resolve($request),
            'replay' => (bool) $resultado['replay'],
            'can' => VentaAbilities::for($user),
        ], 201);
    }

    public function opciones(Request $request, GetVentasOpcionesQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $query($user->id),
            'can' => VentaAbilities::for($user),
        ]);
    }

    public function destroy(int $id, RechazarEliminacionVentaAction $action): never
    {
        $action($id);
    }
}
