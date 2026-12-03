<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaDeleteNotAllowedException;

/**
 * [08.03/RN-009] Las cajas nunca se eliminan.
 */
final class RejectCajaDeletionAction
{
    public function __invoke(int $id): never
    {
        throw new CajaDeleteNotAllowedException;
    }
}
