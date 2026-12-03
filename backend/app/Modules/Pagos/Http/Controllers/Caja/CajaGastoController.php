<?php

namespace App\Modules\Pagos\Http\Controllers\Caja;

use App\Models\User;
use App\Modules\Pagos\Actions\Caja\AnularCajaGastoAction;
use App\Modules\Pagos\Actions\Caja\RegistrarCajaGastoAction;
use App\Modules\Pagos\Actions\Caja\RejectGastoDeletionAction;
use App\Modules\Pagos\Http\Requests\Caja\AnularCajaGastoRequest;
use App\Modules\Pagos\Http\Requests\Caja\RegistrarCajaGastoRequest;
use App\Modules\Pagos\Queries\Caja\GetCajaGastoMotivosQuery;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaPresenter;
use Illuminate\Http\JsonResponse;

/**
 * [08.03] Gastos menores de caja y su catálogo de motivos.
 */
final class CajaGastoController
{
    public function motivos(GetCajaGastoMotivosQuery $query): JsonResponse
    {
        return response()->json(['data' => $query()]);
    }

    public function store(RegistrarCajaGastoRequest $request, RegistrarCajaGastoAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $resultado = $action($request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => CajaPresenter::gasto($resultado->gasto),
            'replay' => $resultado->replay,
            'can' => CajaAbilities::for($actor),
        ], $resultado->replay ? 200 : 201);
    }

    public function anular(
        int $id,
        AnularCajaGastoRequest $request,
        AnularCajaGastoAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        $gasto = $action($id, $request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => CajaPresenter::gasto($gasto),
            'can' => CajaAbilities::for($actor),
        ]);
    }

    public function destroy(int $id, RejectGastoDeletionAction $action): never
    {
        $action($id);
    }
}
