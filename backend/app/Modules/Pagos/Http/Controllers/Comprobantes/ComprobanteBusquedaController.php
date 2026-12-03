<?php

namespace App\Modules\Pagos\Http\Controllers\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Http\Requests\Comprobantes\BuscarComprobanteRequest;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Queries\Comprobantes\BuscarComprobanteQuery;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteAbilities;
use App\Modules\Pagos\Support\Comprobantes\ComprobantePresenter;
use Illuminate\Http\JsonResponse;

/**
 * [08.02] Búsqueda por número (RF-009).
 */
final class ComprobanteBusquedaController
{
    public function buscar(BuscarComprobanteRequest $request, BuscarComprobanteQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $resultados = $query((string) $request->validated('numero'), $actor);

        return response()->json([
            'data' => $resultados->map(static function (Comprobante $comprobante): array {
                return ComprobantePresenter::resumen(
                    $comprobante,
                    $comprobante->entregas->contains(static fn ($e): bool => $e->tipo->value === 'original'),
                    $comprobante->entregas->filter(static fn ($e): bool => $e->tipo->value === 'reimpresion')->count(),
                );
            })->values(),
            'can' => ComprobanteAbilities::for($actor),
        ])->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }
}
