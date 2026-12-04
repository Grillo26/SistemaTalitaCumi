<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Actions\ActualizarArticuloAction;
use App\Modules\Inventario\Actions\CrearArticuloAction;
use App\Modules\Inventario\Actions\RechazarEliminacionArticuloAction;
use App\Modules\Inventario\Http\Requests\IndexArticuloRequest;
use App\Modules\Inventario\Http\Requests\StoreArticuloRequest;
use App\Modules\Inventario\Http\Requests\UpdateArticuloRequest;
use App\Modules\Inventario\Http\Resources\ArticuloInventarioResource;
use App\Modules\Inventario\Queries\GetArticuloQuery;
use App\Modules\Inventario\Queries\GetInventarioResumenQuery;
use App\Modules\Inventario\Queries\ListArticulosQuery;
use App\Modules\Inventario\Support\InventarioAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Artículos del inventario general — módulo 10.1.
 *
 * RF-001, RF-003, RF-006, RF-008, RF-009, RF-012 y RF-014.
 */
final class ArticuloController
{
    public function index(
        IndexArticuloRequest $request,
        ListArticulosQuery $query,
        GetInventarioResumenQuery $resumenQuery,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $hasGlobalScope = $user->can(BranchPermission::GLOBAL_SCOPE);

        $paginator = $query(
            search: $data['search'] ?? null,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            categoriaId: isset($data['categoria_id']) ? (int) $data['categoria_id'] : null,
            estado: $data['estado'] ?? null,
            faltantes: (bool) ($data['faltantes'] ?? false),
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 15),
            sort: (string) ($data['sort'] ?? 'nombre'),
            direction: (string) ($data['direction'] ?? 'asc'),
            actorId: $user->id,
            hasGlobalScope: $hasGlobalScope,
        );

        $resumen = $resumenQuery(
            actorId: $user->id,
            hasGlobalScope: $hasGlobalScope,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
        );

        return response()->json([
            'data' => ArticuloInventarioResource::collection($paginator->items())->resolve($request),
            'resumen' => $resumen,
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
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function show(int $id, Request $request, GetArticuloQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $articulo = $query($id, $user->id, $user->can(BranchPermission::GLOBAL_SCOPE));

        return response()->json([
            'data' => (new ArticuloInventarioResource($articulo))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function store(StoreArticuloRequest $request, CrearArticuloAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $articulo = $action(
            $request->validated(),
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        return response()->json([
            'data' => (new ArticuloInventarioResource($articulo))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ], 201);
    }

    public function update(
        int $id,
        UpdateArticuloRequest $request,
        ActualizarArticuloAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $version = (int) $data['version'];
        unset($data['version']);

        $articulo = $action(
            $id,
            $data,
            $version,
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        return response()->json([
            'data' => (new ArticuloInventarioResource($articulo))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function destroy(int $id, RechazarEliminacionArticuloAction $action): never
    {
        $action($id);
    }
}
