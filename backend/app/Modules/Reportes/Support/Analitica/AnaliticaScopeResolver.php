<?php

namespace App\Modules\Reportes\Support\Analitica;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Reportes\Exceptions\SucursalReporteNoAccesibleException;

/**
 * Alcance de sucursales del reporte analítico.
 *
 * Sin `sucursal_id` se usa el conjunto de sucursales accesibles; los reportes
 * por servicio/profesional consolidan y el reporte por sucursal compara todas.
 */
final class AnaliticaScopeResolver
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
