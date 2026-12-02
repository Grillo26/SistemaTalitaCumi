<?php

namespace App\Modules\Pagos\Http\Controllers\Caja;

use App\Models\User;
use App\Modules\Pagos\Actions\Caja\AbrirCajaAction;
use App\Modules\Pagos\Actions\Caja\CerrarCajaAction;
use App\Modules\Pagos\Actions\Caja\ReabrirCajaAction;
use App\Modules\Pagos\Actions\Caja\RejectCajaDeletionAction;
use App\Modules\Pagos\Http\Requests\Caja\AbrirCajaRequest;
use App\Modules\Pagos\Http\Requests\Caja\CerrarCajaRequest;
use App\Modules\Pagos\Http\Requests\Caja\IndexCajaRequest;
use App\Modules\Pagos\Http\Requests\Caja\ReabrirCajaRequest;
use App\Modules\Pagos\Queries\Caja\GetCajaDiaQuery;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaPresenter;
use Illuminate\Http\JsonResponse;

/**
 * [08.03] Caja diaria: consulta, apertura, cierre y reapertura.
 *
 * Delgado: Request -> Action | Query -> JSON. El alcance por sucursal se
 * valida en las Queries y Actions.
 */
final class CajaController
{
    public function dia(IndexCajaRequest $request, GetCajaDiaQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query(
            $actor,
            isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            $data['fecha'] ?? null,
        );

        $can = $payload['can'];
        unset($payload['can']);

        return response()->json(['data' => $payload, 'can' => $can]);
    }

    public function abrir(AbrirCajaRequest $request, AbrirCajaAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $resultado = $action($request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => [
                'caja' => CajaPresenter::fila($resultado['caja']),
                'reutilizada' => $resultado['reutilizada'],
            ],
            'can' => CajaAbilities::for($actor),
        ], $resultado['reutilizada'] ? 200 : 201);
    }

    public function cerrar(CerrarCajaRequest $request, CerrarCajaAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $cierre = $action($request->validated(), $actor, $request->ip());
        $cierre->load(['entregas', 'reemplazadoPor:id,reemplaza_a_id', 'sucursal:id,codigo,nombre']);

        return response()->json([
            'data' => CajaPresenter::cierre($cierre),
            'can' => CajaAbilities::for($actor),
        ], 201);
    }

    public function reabrir(ReabrirCajaRequest $request, ReabrirCajaAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $caja = $action($request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => CajaPresenter::fila($caja),
            'can' => CajaAbilities::for($actor),
        ]);
    }

    public function destroy(int $id, RejectCajaDeletionAction $action): never
    {
        $action($id);
    }
}
