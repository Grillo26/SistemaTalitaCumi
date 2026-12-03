<?php

namespace App\Modules\Pagos\Http\Controllers\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Actions\PlanCuotas\RegistrarPagoPlanCuotasAction;
use App\Modules\Pagos\Http\Requests\PlanCuotas\RegistrarPagoPlanCuotasRequest;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasAbilities;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPresenter;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use Illuminate\Http\JsonResponse;

/**
 * [08.05/RF-006, CU-02, CA-003, CA-004] Pago imputado a cuotas.
 */
final class CuotaPagoController
{
    public function store(
        int $plan,
        RegistrarPagoPlanCuotasRequest $request,
        RegistrarPagoPlanCuotasAction $action,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $resultado = $action($plan, $request->validated(), $actor, $request->ip());
        $resultado->plan->load('cuotas.cuotaPagos.pago');
        $can = PlanCuotasAbilities::for($actor);

        return response()->json([
            'data' => [
                'plan' => PlanCuotasPresenter::detalle($resultado->plan, $settings->hoy(), $can),
                'pago' => PlanCuotasPresenter::pago($resultado->pago),
                'replay' => $resultado->replay,
            ],
            'can' => $can,
        ], $resultado->replay ? 200 : 201);
    }
}
