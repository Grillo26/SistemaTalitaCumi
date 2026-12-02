<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Exceptions\Caja\CajaCierreNotFoundException;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaPresenter;

/**
 * [08.03/RF-012, RF-013, CA-009]
 *
 * Detalle de un cierre con su snapshot inmutable. Fuera de alcance: 404.
 */
final class GetCajaCierreQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    public function modelo(int $id, User $actor): CajaCierre
    {
        $accesibles = $this->access->accesibles($actor->id);

        $cierre = $accesibles === []
            ? null
            : CajaCierre::query()
                ->porSucursales($accesibles)
                ->with(['caja:id,version,estado', 'sucursal:id,codigo,nombre', 'entregas', 'reemplazaA:id,version', 'reemplazadoPor:id,version,reemplaza_a_id'])
                ->whereKey($id)
                ->first();

        if ($cierre === null) {
            throw new CajaCierreNotFoundException;
        }

        return $cierre;
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $id, User $actor): array
    {
        $cierre = $this->modelo($id, $actor);

        return [
            'data' => CajaPresenter::cierre($cierre) + [
                'sucursal_codigo' => $cierre->sucursal?->codigo,
                'sucursal_nombre' => $cierre->sucursal?->nombre,
                'contenido' => $cierre->contenido,
                'reemplaza_a' => $cierre->reemplazaA === null
                    ? null
                    : ['id' => (int) $cierre->reemplazaA->id, 'version' => (int) $cierre->reemplazaA->version],
                'reemplazado_por' => $cierre->reemplazadoPor === null
                    ? null
                    : ['id' => (int) $cierre->reemplazadoPor->id, 'version' => (int) $cierre->reemplazadoPor->version],
            ],
            'can' => CajaAbilities::for($actor),
        ];
    }
}
