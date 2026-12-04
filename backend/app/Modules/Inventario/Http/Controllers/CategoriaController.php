<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Actions\ActualizarCategoriaAction;
use App\Modules\Inventario\Actions\CambiarEstadoCategoriaAction;
use App\Modules\Inventario\Actions\CrearCategoriaAction;
use App\Modules\Inventario\Actions\RechazarEliminacionCategoriaAction;
use App\Modules\Inventario\Http\Requests\ChangeCategoriaStatusRequest;
use App\Modules\Inventario\Http\Requests\IndexCategoriaRequest;
use App\Modules\Inventario\Http\Requests\StoreCategoriaRequest;
use App\Modules\Inventario\Http\Requests\UpdateCategoriaRequest;
use App\Modules\Inventario\Http\Resources\CategoriaInventarioResource;
use App\Modules\Inventario\Queries\GetCategoriaQuery;
use App\Modules\Inventario\Queries\ListCategoriasQuery;
use App\Modules\Inventario\Support\InventarioAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Categorías del inventario general — módulo 10.1 (RF-002).
 */
final class CategoriaController
{
    public function index(IndexCategoriaRequest $request, ListCategoriasQuery $query): JsonResponse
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
            'data' => CategoriaInventarioResource::collection($categorias)->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function show(int $id, Request $request, GetCategoriaQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => (new CategoriaInventarioResource($query($id)))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function store(StoreCategoriaRequest $request, CrearCategoriaAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $categoria = $action($request->validated(), $user->id, $request->ip());

        return response()->json([
            'data' => (new CategoriaInventarioResource($categoria))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ], 201);
    }

    public function update(
        int $id,
        UpdateCategoriaRequest $request,
        ActualizarCategoriaAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $version = (int) $data['version'];
        unset($data['version']);

        $categoria = $action($id, $data, $version, $user->id, $request->ip());

        return response()->json([
            'data' => (new CategoriaInventarioResource($categoria))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }

    public function activate(
        int $id,
        ChangeCategoriaStatusRequest $request,
        CambiarEstadoCategoriaAction $action,
    ): JsonResponse {
        return $this->changeStatus($id, true, $request, $action);
    }

    public function deactivate(
        int $id,
        ChangeCategoriaStatusRequest $request,
        CambiarEstadoCategoriaAction $action,
    ): JsonResponse {
        return $this->changeStatus($id, false, $request, $action);
    }

    public function destroy(int $id, RechazarEliminacionCategoriaAction $action): never
    {
        $action($id);
    }

    private function changeStatus(
        int $id,
        bool $targetStatus,
        ChangeCategoriaStatusRequest $request,
        CambiarEstadoCategoriaAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $categoria = $action(
            $id,
            $targetStatus,
            $data['motivo'] ?? null,
            (int) $data['version'],
            $user->id,
            $request->ip(),
        );

        return response()->json([
            'data' => (new CategoriaInventarioResource($categoria))->resolve($request),
            'can' => InventarioAbilities::for($user),
        ]);
    }
}
