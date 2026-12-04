<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Actions\RegistrarConteoAction;
use App\Modules\Inventario\Http\Requests\IndexConteoRequest;
use App\Modules\Inventario\Http\Requests\StoreConteoRequest;
use App\Modules\Inventario\Http\Resources\ArticuloInventarioResource;
use App\Modules\Inventario\Http\Resources\ConteoInventarioResource;
use App\Modules\Inventario\Queries\ListConteosQuery;
use App\Modules\Inventario\Support\InventarioAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;

/**
 * Conteos e historial del inventario general — módulo 10.1.
 *
 * RF-004, RF-005, RF-009 y RF-012.
 */
final class ConteoController
{
    public function index(
        int $id,
        IndexConteoRequest $request,
        ListConteosQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $paginator = $query(
            articuloId: $id,
            actorId: $user->id,
            hasGlobalScope: $user->can(BranchPermission::GLOBAL_SCOPE),
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 10),
        );

        return response()->json([
            'data' => ConteoInventarioResource::collection($paginator->items())->resolve($request),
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

    public function store(
        int $id,
        StoreConteoRequest $request,
        RegistrarConteoAction $action,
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

        return response()->json([
            'data' => [
                'articulo' => (new ArticuloInventarioResource($resultado['articulo']))->resolve($request),
                'conteo' => (new ConteoInventarioResource($resultado['conteo']))->resolve($request),
            ],
            'can' => InventarioAbilities::for($user),
        ], 201);
    }
}
