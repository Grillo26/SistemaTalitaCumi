<?php

namespace App\Modules\Reportes\Http\Controllers\Alertas;

use App\Models\User;
use App\Modules\Reportes\Actions\Alertas\MarcarAlertaAtendidaAction;
use App\Modules\Reportes\Actions\Alertas\RevertirAlertaAtendidaAction;
use App\Modules\Reportes\Http\Requests\Alertas\AtenderAlertaRequest;
use App\Modules\Reportes\Http\Requests\Alertas\RevertirAlertaRequest;
use App\Modules\Reportes\Support\Alertas\AlertaAbilities;
use Illuminate\Http\JsonResponse;

/**
 * [09.2/RF-008, RF-014, RN-009] Atención y reversión de alertas.
 */
final class AlertaAtencionController
{
    public function atender(
        AtenderAlertaRequest $request,
        MarcarAlertaAtendidaAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        $resultado = $action($request->validated(), $actor, $request->ip());

        return response()->json([
            'data' => $resultado,
            'can' => AlertaAbilities::for($actor),
        ]);
    }

    public function revertir(
        int $id,
        RevertirAlertaRequest $request,
        RevertirAlertaAtendidaAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $action(
                $id,
                (string) $request->validated('motivo_reversion'),
                $actor,
                $request->ip(),
            ),
            'can' => AlertaAbilities::for($actor),
        ]);
    }
}
