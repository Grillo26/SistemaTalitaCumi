<?php

namespace App\Modules\Pagos\Queries\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasNoEncontradoException;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasAbilities;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPresenter;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;

/**
 * Detalle de un plan de cuotas (08.05/RF-008).
 */
final class GetPlanCuotasQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly PlanCuotasSettings $settings,
    ) {}

    public function modelo(int $id, User $actor): PlanCuota
    {
        $accesibles = $this->access->accesibles($actor->id);

        $plan = $accesibles === []
            ? null
            : PlanCuota::query()
                ->porSucursales($accesibles)
                ->with(['cuotas.cuotaPagos.pago'])
                ->withCount('cuotaPagos')
                ->whereKey($id)
                ->first();

        if ($plan === null) {
            throw new PlanCuotasNoEncontradoException;
        }

        return $plan;
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $id, User $actor): array
    {
        $plan = $this->modelo($id, $actor);
        $can = PlanCuotasAbilities::for($actor);

        return [
            'data' => PlanCuotasPresenter::detalle($plan, $this->settings->hoy(), $can),
            'can' => $can,
        ];
    }
}
