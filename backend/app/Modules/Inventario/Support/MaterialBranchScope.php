<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;

/**
 * Alcance por sucursal del catálogo de materiales (10.2/RF-012).
 */
final class MaterialBranchScope
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @return list<int>
     */
    public function accesibles(int $actorId): array
    {
        return $this->access->accesibles($actorId);
    }

    public function assertTieneAlcance(int $actorId, bool $hasGlobalScope): void
    {
        if (! $hasGlobalScope && $this->accesibles($actorId) === []) {
            throw new SucursalNoAccesibleException;
        }
    }

    public function assertAcceso(int $actorId, int $sucursalId, bool $hasGlobalScope): void
    {
        if (! $hasGlobalScope && ! $this->access->puedeAcceder($actorId, $sucursalId)) {
            throw new SucursalNoAccesibleException;
        }

        if ($hasGlobalScope && ! in_array($sucursalId, $this->accesibles($actorId), true)) {
            throw new SucursalNoAccesibleException;
        }
    }

    public function seleccionar(int $actorId, ?int $sucursalId, bool $hasGlobalScope): int
    {
        if ($sucursalId !== null) {
            $this->assertAcceso($actorId, $sucursalId, $hasGlobalScope);

            return $sucursalId;
        }

        $accesibles = $this->accesibles($actorId);

        if ($accesibles === []) {
            throw new SucursalNoAccesibleException;
        }

        return $accesibles[0];
    }
}
