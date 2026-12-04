<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Reportes\Exceptions\SucursalReporteNoAccesibleException;

/**
 * Resuelve el alcance de sucursales del panel 9.2.
 *
 * Sin `sucursal_id` se consultan todas las sucursales accesibles. No hay
 * restricción de consolidado: el panel es operativo y cada rol ve su alcance.
 */
final class AlertaScopeResolver
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @return array{sucursalIds:list<int>, sucursalId:?int, consolidado:bool}
     */
    public function __invoke(User $actor, ?int $sucursalId): array
    {
        $accesibles = $this->access->accesibles($actor->id);

        if ($accesibles === []) {
            throw new SucursalReporteNoAccesibleException(
                'No tenés sucursales activas asignadas. Contactá a Administración.',
            );
        }

        if ($sucursalId !== null) {
            if (! in_array($sucursalId, $accesibles, true)) {
                throw new SucursalReporteNoAccesibleException;
            }

            return [
                'sucursalIds' => [$sucursalId],
                'sucursalId' => $sucursalId,
                'consolidado' => false,
            ];
        }

        return [
            'sucursalIds' => array_values($accesibles),
            'sucursalId' => null,
            'consolidado' => count($accesibles) > 1,
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(User $actor, ?int $sucursalId): array
    {
        $scope = ($this)($actor, $sucursalId);

        return $scope['sucursalIds'];
    }
}
