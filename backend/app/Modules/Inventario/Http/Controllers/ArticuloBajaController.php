<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Actions\DarDeBajaArticuloAction;
use App\Modules\Inventario\Http\Requests\BajaArticuloRequest;
use App\Modules\Inventario\Http\Resources\ArticuloInventarioResource;
use App\Modules\Inventario\Http\Resources\ConteoInventarioResource;
use App\Modules\Inventario\Support\InventarioAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;

/**
 * Baja de artículos del inventario general (10.1/RF-007, RN-005).
 */
final class ArticuloBajaController
{
    public function store(
        int $id,
        BajaArticuloRequest $request,
        DarDeBajaArticuloAction $action,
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
        ]);
    }
}
