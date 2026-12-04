<?php

namespace App\Modules\Reportes\Http\Controllers\Vencimientos;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Vencimientos\IndexVencimientoRequest;
use App\Modules\Reportes\Queries\Vencimientos\GetVencimientoOpcionesQuery;
use App\Modules\Reportes\Support\Vencimientos\VencimientoAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [09.3/RF-004] Opciones de filtros del reporte de vencimientos.
 */
final class VencimientoOpcionesController
{
    public function index(
        IndexVencimientoRequest $request,
        GetVencimientoOpcionesQuery $query,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $query($request->validated(), $actor),
            'can' => VencimientoAbilities::for($actor),
        ]);
    }
}
