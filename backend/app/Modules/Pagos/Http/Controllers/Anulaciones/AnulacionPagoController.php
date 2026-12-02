<?php

namespace App\Modules\Pagos\Http\Controllers\Anulaciones;

use App\Models\User;
use App\Modules\Pagos\Actions\Anulaciones\AnularPagoAction;
use App\Modules\Pagos\Http\Requests\Anulaciones\StoreAnulacionPagoRequest;
use App\Modules\Pagos\Queries\Anulaciones\GetAnulacionPagoQuery;
use App\Modules\Pagos\Support\Anulaciones\AnulacionAbilities;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPresenter;
use App\Modules\Pagos\Support\PagoPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * [08.04/RF-001, RF-007, RF-016] Preview y confirmación de la anulación.
 *
 * El GET se abre con `pago.ver` y filtra el efecto por `pago.anular` y los
 * datos históricos por `anulacion.ver`. El POST exige `pago.anular`.
 */
final class AnulacionPagoController
{
    public function show(int $pagoId, Request $request, GetAnulacionPagoQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $query($pagoId, $actor);

        return response()->json([
            'data' => [
                'pago' => PagoPresenter::fila($data['pago']),
                'anulacion' => $data['anulacion_visible'] && $data['anulacion'] !== null
                    ? AnulacionPresenter::fila($data['anulacion'])
                    : null,
                'grupo' => AnulacionPresenter::grupo($data['grupo']),
                'efecto' => $data['efecto']?->toArray(),
                'efecto_hash' => $data['efecto']?->hash,
                'motivos' => $data['motivos']
                    ->map(static fn ($motivo): array => AnulacionPresenter::motivo($motivo))
                    ->values(),
                'puede_anular' => $data['puede_anular'],
                'advertencia_grupo' => count($data['grupo']) > 1
                    ? 'Este pago forma parte de un pago combinado; se anula solo esta línea.'
                    : null,
            ],
            'can' => AnulacionAbilities::for($actor),
        ]);
    }

    public function store(int $pagoId, StoreAnulacionPagoRequest $request, AnularPagoAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $resultado = $action($pagoId, $request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => [
                'pago' => AnulacionPresenter::pagoResumen($resultado->pago),
                'anulacion' => AnulacionPresenter::fila($resultado->anulacion),
                'comprobante_anulacion' => AnulacionPresenter::comprobante($resultado->comprobante),
                'efecto' => $resultado->efecto->toArray(),
                'grupo' => AnulacionPresenter::grupo($resultado->grupo),
            ],
            'can' => AnulacionAbilities::for($actor),
        ], 201);
    }
}
