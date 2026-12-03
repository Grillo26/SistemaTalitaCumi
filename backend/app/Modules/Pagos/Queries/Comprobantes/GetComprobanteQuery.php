<?php

namespace App\Modules\Pagos\Queries\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteNotFoundException;
use App\Modules\Pagos\Models\Comprobante;

/**
 * Detalle de un comprobante dentro del alcance (08.02/RF-009, RF-012).
 */
final class GetComprobanteQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    public function __invoke(int $id, User $actor): Comprobante
    {
        $accesibles = $this->access->accesibles($actor->id);

        $comprobante = $accesibles === []
            ? null
            : Comprobante::query()
                ->with(['pago', 'entregas'])
                ->porSucursales($accesibles)
                ->whereKey($id)
                ->first();

        if ($comprobante === null) {
            throw new ComprobanteNotFoundException;
        }

        return $comprobante;
    }
}
