<?php

namespace App\Modules\Pagos\Http\Controllers\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Http\Requests\PlanCuotas\IndexAlertasCuotasRequest;
use App\Modules\Pagos\Queries\PlanCuotas\GetAlertasCuotasQuery;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [08.05/RF-009, CU-03, CA-005, CA-006] Panel de cuotas por vencer/vencidas.
 */
final class PlanCuotasAlertaController
{
    public function index(
        IndexAlertasCuotasRequest $request,
        GetAlertasCuotasQuery $query,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $resultado = $query(
            $actor,
            $data,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
            $request->ip(),
        );
        $paginador = $resultado['paginador'];

        return response()->json([
            'data' => $paginador->items(),
            'links' => [
                'first' => $paginador->url(1),
                'last' => $paginador->url($paginador->lastPage()),
                'prev' => $paginador->previousPageUrl(),
                'next' => $paginador->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
                'from' => $paginador->firstItem(),
                'to' => $paginador->lastItem(),
            ],
            'dias_alerta' => $resultado['dias'],
            'hoy' => $resultado['hoy'],
            'can' => PlanCuotasAbilities::for($actor),
        ]);
    }
}
