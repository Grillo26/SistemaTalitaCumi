<?php

namespace App\Modules\Pagos\Rules\Caja;

/**
 * Monto de un gasto menor (08.03/RF-005, RN-004). Debe ser mayor que cero.
 */
final class MontoGastoRule
{
    public const COMPROBANTE_MAXIMO = 255;

    public static function normalizar(mixed $monto): string
    {
        return MontoCajaRule::normalizar(
            $monto,
            false,
            'El monto del gasto debe ser un decimal mayor a cero, con máximo dos decimales.',
        );
    }
}
