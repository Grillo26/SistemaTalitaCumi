<?php

namespace App\Modules\Pagos\Queries\Anulaciones;

use App\Models\User;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Exceptions\BranchNotFoundException;
use App\Modules\Pagos\Models\MotivoAnulacion;

/**
 * [08.04/RF-012, CU-03] Opciones del listado: sucursales del alcance y
 * motivos activos. Evita que el frontend dependa de 01.
 */
final class GetAnulacionOpcionesQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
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
                // El alcance es fail-closed; una sucursal desaparecida se omite.
            }
        }

        return [
            'sucursales' => $sucursales,
            'motivos' => MotivoAnulacion::query()
                ->activos()
                ->ordenados()
                ->get()
                ->map(static fn (MotivoAnulacion $motivo): array => [
                    'id' => (int) $motivo->id,
                    'codigo' => $motivo->codigo,
                    'nombre' => $motivo->nombre,
                    'requiere_observacion' => (bool) $motivo->requiere_observacion,
                    'orden' => (int) $motivo->orden,
                ])
                ->values()
                ->all(),
        ];
    }
}
