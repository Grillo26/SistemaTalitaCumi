<?php

namespace App\Modules\Pagos\Queries\PlanCuotas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Exceptions\BranchNotFoundException;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;

/**
 * Opciones del listado y del formulario de plan (08.05/RF-013).
 */
final class GetPlanCuotasOpcionesQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
        private readonly PlanCuotasSettings $settings,
        private readonly PayableEntityContract $entidades,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $actor): array
    {
        $sucursales = [];

        foreach ($this->access->accesibles($actor->id) as $sucursalId) {
            try {
                $branch = $this->branches->datosComprobante($sucursalId);
                $sucursales[] = [
                    'id' => $branch->id,
                    'codigo' => $branch->codigo,
                    'nombre' => $branch->nombre,
                ];
            } catch (BranchNotFoundException) {
                // Alcance fail-closed; se omite una sucursal desaparecida.
            }
        }

        return [
            'sucursales' => $sucursales,
            'estados' => array_map(
                static fn (EstadoPlanCuotas $estado): array => [
                    'value' => $estado->value,
                    'label' => $estado->label(),
                ],
                EstadoPlanCuotas::cases(),
            ),
            'max_cuotas' => $this->settings->maxCuotas(),
            'dias_alerta' => $this->settings->diasAlerta(),
            'hoy' => $this->settings->hoy(),
            'payable_entities' => $this->entidades->disponible(),
        ];
    }
}
