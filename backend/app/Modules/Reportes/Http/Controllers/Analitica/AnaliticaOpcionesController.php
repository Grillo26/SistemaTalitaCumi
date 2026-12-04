<?php

namespace App\Modules\Reportes\Http\Controllers\Analitica;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Analitica\OpcionesAnaliticaRequest;
use App\Modules\Reportes\Queries\Analitica\GetAnaliticaOpcionesQuery;
use App\Modules\Reportes\Support\Analitica\AnaliticaAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [09.4/RF-007] Opciones de filtros del reporte analítico.
 */
final class AnaliticaOpcionesController
{
    public function index(
        OpcionesAnaliticaRequest $request,
        GetAnaliticaOpcionesQuery $query,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $query($request->validated(), $actor),
            'can' => AnaliticaAbilities::for($actor),
        ]);
    }
}
