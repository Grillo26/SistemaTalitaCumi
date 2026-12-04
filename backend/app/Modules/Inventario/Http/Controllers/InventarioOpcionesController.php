<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Queries\GetInventarioOpcionesQuery;
use App\Modules\Inventario\Support\InventarioAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Opciones de categorías y sucursales para el inventario (10.1/RF-012).
 */
final class InventarioOpcionesController
{
    public function show(
        Request $request,
        GetInventarioOpcionesQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $query($user->id),
            'can' => InventarioAbilities::for($user),
        ]);
    }
}
