<?php

namespace App\Modules\Pagos\Actions\Comprobantes;

use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteDeleteNotAllowedException;

/**
 * RN-006: los comprobantes no se eliminan.
 */
final class RejectComprobanteDeletionAction
{
    public function __invoke(int $id): never
    {
        throw new ComprobanteDeleteNotAllowedException;
    }
}
