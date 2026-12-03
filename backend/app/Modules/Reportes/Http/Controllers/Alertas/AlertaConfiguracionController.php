<?php

namespace App\Modules\Reportes\Http\Controllers\Alertas;

use App\Models\User;
use App\Modules\Reportes\Actions\Alertas\UpdateAlertaConfiguracionAction;
use App\Modules\Reportes\Http\Requests\Alertas\UpdateAlertaConfiguracionRequest;
use App\Modules\Reportes\Queries\Alertas\GetAlertaConfiguracionQuery;
use App\Modules\Reportes\Support\Alertas\AlertaAbilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * [09.2/RF-012, RNF-011] Configuración de ventana y plantilla de WhatsApp.
 */
final class AlertaConfiguracionController
{
    public function show(Request $request, GetAlertaConfiguracionQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $query(),
            'can' => AlertaAbilities::for($actor),
        ]);
    }

    public function update(
        UpdateAlertaConfiguracionRequest $request,
        UpdateAlertaConfiguracionAction $action,
        GetAlertaConfiguracionQuery $query,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        $action($request->validated(), $actor);

        return response()->json([
            'data' => $query(),
            'can' => AlertaAbilities::for($actor),
        ]);
    }
}
