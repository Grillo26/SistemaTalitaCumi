<?php

namespace App\Modules\Pagos\Rules\Caja;

use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Exceptions\Caja\CajaVersionConflictoException;
use App\Modules\Pagos\Exceptions\Caja\CajaYaCerradaException;
use App\Modules\Pagos\Models\Caja;

/**
 * Reglas de cierre y reapertura (08.03/RF-008, RF-011, RN-006, RN-008).
 */
final class CajaCierreRule
{
    public static function assertPuedeCerrar(Caja $caja): void
    {
        if ($caja->estado !== EstadoCaja::ABIERTA) {
            throw new CajaYaCerradaException;
        }
    }

    public static function assertVersion(Caja $caja, int $version): void
    {
        if ((int) $caja->version !== $version) {
            throw new CajaVersionConflictoException;
        }
    }
}
