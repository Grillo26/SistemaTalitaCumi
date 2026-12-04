<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Actions\MaterialesCategorias\ActualizarCategoriaMaterialAction;
use App\Modules\Inventario\Actions\MaterialesCategorias\CambiarEstadoCategoriaMaterialAction;
use App\Modules\Inventario\Actions\MaterialesCategorias\CrearCategoriaMaterialAction;
use App\Modules\Inventario\Actions\MaterialesCategorias\RechazarEliminacionCategoriaMaterialAction;
use App\Modules\Inventario\Http\Requests\Materiales\ChangeCategoriaMaterialStatusRequest;
use App\Modules\Inventario\Http\Requests\Materiales\IndexCategoriaMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\StoreCategoriaMaterialRequest;
use App\Modules\Inventario\Http\Requests\Materiales\UpdateCategoriaMaterialRequest;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialCategoriaResource;
use App\Modules\Inventario\Queries\Materiales\GetCategoriaMaterialQuery;
use App\Modules\Inventario\Queries\Materiales\ListCategoriasMaterialQuery;
use App\Modules\Inventario\Support\MaterialAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Categorías de materiales — módulo 10.2 (RF-002).
 */
final class MaterialCategoriaController
{
    public function index(IndexCategoriaMaterialRequest $request, ListCategoriasMaterialQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $categorias = $query(
            search: $data['search'] ?? null,
            estado: $data['estado'] ?? null,
            sort: (string) ($data['sort'] ?? 'nombre'),
            direction: (string) ($data['direction'] ?? 'asc'),
        );

        return response()->json([
            'data' => MaterialCategoriaResource::collection($categorias)->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function show(int $id, Request $request, GetCategoriaMaterialQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => (new MaterialCategoriaResource($query($id)))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function store(StoreCategoriaMaterialRequest $request, CrearCategoriaMaterialAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $categoria = $action($request->validated(), $user->id, $request->ip());

        return response()->json([
            'data' => (new MaterialCategoriaResource($categoria))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ], 201);
    }

    public function update(
        int $id,
        UpdateCategoriaMaterialRequest $request,
        ActualizarCategoriaMaterialAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $version = (int) $data['version'];
        unset($data['version']);

        $categoria = $action($id, $data, $version, $user->id, $request->ip());

        return response()->json([
            'data' => (new MaterialCategoriaResource($categoria))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }

    public function activate(
        int $id,
        ChangeCategoriaMaterialStatusRequest $request,
        CambiarEstadoCategoriaMaterialAction $action,
    ): JsonResponse {
        return $this->changeStatus($id, true, $request, $action);
    }

    public function deactivate(
        int $id,
        ChangeCategoriaMaterialStatusRequest $request,
        CambiarEstadoCategoriaMaterialAction $action,
    ): JsonResponse {
        return $this->changeStatus($id, false, $request, $action);
    }

    public function destroy(int $id, RechazarEliminacionCategoriaMaterialAction $action): never
    {
        $action($id);
    }

    private function changeStatus(
        int $id,
        bool $target,
        ChangeCategoriaMaterialStatusRequest $request,
        CambiarEstadoCategoriaMaterialAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $categoria = $action(
            $id,
            $target,
            $data['motivo'] ?? null,
            (int) $data['version'],
            $user->id,
            $request->ip(),
        );

        return response()->json([
            'data' => (new MaterialCategoriaResource($categoria))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }
}
