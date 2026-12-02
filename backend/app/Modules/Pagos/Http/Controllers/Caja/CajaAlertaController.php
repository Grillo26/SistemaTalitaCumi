<?php

namespace App\Modules\Pagos\Http\Controllers\Caja;

use App\Models\User;
use App\Modules\Pagos\Http\Requests\Caja\IndexCajaAlertaRequest;
use App\Modules\Pagos\Queries\Caja\GetCajaAlertasQuery;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [08.03/RF-017] Alerta de cajas sin cerrar. Sin notificaciones push.
 */
final class CajaAlertaController
{
    public function index(IndexCajaAlertaRequest $request, GetCajaAlertasQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        return response()->json([
            'data' => $query($actor, isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null),
            'can' => CajaAbilities::for($actor),
        ]);
    }
}
