<?php

namespace App\Modules\Reportes\Support\Ingresos;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Reportes\Exceptions\ReporteConsolidadoNoPermitidoException;
use App\Modules\Reportes\Exceptions\SucursalReporteNoAccesibleException;
use App\Modules\Reportes\Support\ReportePermission;

/**
 * Resuelve las sucursales del reporte y valida el permiso del tipo.
 *
 * Un usuario sin sucursales accesibles no opera. Una sucursal fuera de alcance
 * devuelve 403, a diferencia de los listados paginados que devuelven vacío.
 */
final class IngresoScopeResolver
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @return array{sucursalIds:list<int>, sucursalId:?int, consolidado:bool}
     */
    public function __invoke(User $actor, ?int $sucursalId, string $tipo): array
    {
        ReportePermission::assertTipo($actor, $tipo);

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

        if (! $actor->can(ReportePermission::VER_CONSOLIDADO)) {
            throw new ReporteConsolidadoNoPermitidoException;
        }

        return [
            'sucursalIds' => array_values($accesibles),
            'sucursalId' => null,
            'consolidado' => true,
        ];
    }
}
