<?php

namespace App\Modules\Pagos\Http\Controllers\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Actions\PlanCuotas\AnularCuotaAction;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaDeleteNotAllowedException;
use App\Modules\Pagos\Http\Requests\PlanCuotas\AnularCuotaRequest;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasAbilities;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPresenter;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use Illuminate\Http\JsonResponse;

/**
 * [08.05/RF-010, RF-011, CA-008] Anulación de cuota.
 */
final class CuotaController
{
    public function anular(
        int $plan,
        int $cuota,
        AnularCuotaRequest $request,
        AnularCuotaAction $action,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $modelo = $action($plan, $cuota, $request->validated(), $actor, $request->ip());
        $modelo->load('cuotas.cuotaPagos.pago');
        $can = PlanCuotasAbilities::for($actor);

        return response()->json([
            'data' => PlanCuotasPresenter::detalle($modelo, $settings->hoy(), $can),
            'can' => $can,
        ]);
    }

    public function destroy(int $plan, int $cuota): never
    {
        throw new CuotaDeleteNotAllowedException;
    }
}
