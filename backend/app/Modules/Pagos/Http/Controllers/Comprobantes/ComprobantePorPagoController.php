<?php

namespace App\Modules\Pagos\Http\Controllers\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Queries\Comprobantes\GetComprobantePorPagoQuery;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteAbilities;
use App\Modules\Pagos\Support\Comprobantes\ComprobantePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * [08.02] Comprobantes de un pago para abrir el visor tras el registro (RF-001).
 */
final class ComprobantePorPagoController
{
    public function show(int $pagoId, Request $request, GetComprobantePorPagoQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $comprobantes = $query($pagoId, $actor);

        return response()->json([
            'data' => $comprobantes->map(static fn (Comprobante $c): array => ComprobantePresenter::detalle(
                $c,
                $c->entregas->contains(static fn ($e): bool => $e->tipo->value === 'original'),
                $c->entregas->filter(static fn ($e): bool => $e->tipo->value === 'reimpresion')->count(),
            ))->values(),
            'can' => ComprobanteAbilities::for($actor),
        ])->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }
}
