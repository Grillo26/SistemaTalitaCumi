<?php

namespace App\Modules\Reportes\Support\Vencimientos;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Reportes\Exceptions\SucursalReporteNoAccesibleException;

/**
 * Resuelve el alcance de sucursales del reporte 9.3.
 *
 * Sin `sucursal_id` se consultan todas las sucursales accesibles; el reporte
 * no exige un permiso extra de consolidado.
 */
final class VencimientoScopeResolver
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
}
