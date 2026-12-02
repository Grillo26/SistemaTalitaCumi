<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Modules\Pagos\Exceptions\Caja\CierreDeleteNotAllowedException;

/**
 * [08.03/RN-009] Los cierres se conservan; solo se reabren.
 */
final class RejectCierreDeletionAction
{
    public function __invoke(int $id): never
    {
        throw new CierreDeleteNotAllowedException;
    }
}
