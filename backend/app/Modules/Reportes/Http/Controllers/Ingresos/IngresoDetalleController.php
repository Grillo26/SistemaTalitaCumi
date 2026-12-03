<?php

namespace App\Modules\Reportes\Http\Controllers\Ingresos;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Ingresos\DetalleIngresoRequest;
use App\Modules\Reportes\Queries\Ingresos\GetIngresoDetalleQuery;
use App\Modules\Reportes\Support\ReporteAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [09.1/RF-013] Detalle paginado de los pagos que componen el reporte.
 */
final class IngresoDetalleController
{
    public function index(DetalleIngresoRequest $request, GetIngresoDetalleQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $paginador = $query(
            $data,
            $actor,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
        );

        return response()->json([
            'data' => collect($paginador->items())->values(),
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
            'can' => ReporteAbilities::for($actor),
        ]);
    }
}
