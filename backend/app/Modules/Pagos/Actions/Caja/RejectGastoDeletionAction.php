<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Modules\Pagos\Exceptions\Caja\GastoDeleteNotAllowedException;

/**
 * [08.03/RN-004] Los gastos se anulan con motivo; nunca se borran.
 */
final class RejectGastoDeletionAction
{
    public function __invoke(int $id): never
    {
        throw new GastoDeleteNotAllowedException;
    }
}
