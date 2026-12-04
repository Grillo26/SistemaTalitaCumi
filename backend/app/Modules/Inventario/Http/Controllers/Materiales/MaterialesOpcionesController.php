<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Queries\Materiales\GetMaterialesOpcionesQuery;
use App\Modules\Inventario\Support\MaterialAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Opciones de categorías y sucursales del catálogo (10.2/RF-012).
 */
final class MaterialesOpcionesController
{
    public function show(Request $request, GetMaterialesOpcionesQuery $query): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $query($user->id),
            'can' => MaterialAbilities::for($user),
        ]);
    }
}
