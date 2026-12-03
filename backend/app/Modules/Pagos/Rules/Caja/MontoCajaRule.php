<?php

namespace App\Modules\Pagos\Rules\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaMontoInvalidoException;

/**
 * Monto de caja (08.03/RF-001, RF-008, RN-005).
 *
 * Dinero como string decimal exacto, máximo dos decimales. Nunca usa float ni
 * redondea: un valor con más decimales se rechaza.
 */
final class MontoCajaRule
{
    public const MAXIMO = '9999999999.99';

    public static function normalizar(
        mixed $monto,
        bool $permiteCero = false,
        string $mensaje = 'El monto debe ser un decimal con máximo dos decimales.',
    ): string {
        if (is_int($monto)) {
            $monto = (string) $monto;
        }

        if (! is_string($monto) || preg_match('/^\d{1,10}(\.\d{1,2})?$/', trim($monto)) !== 1) {
            throw new CajaMontoInvalidoException($mensaje);
        }

        $normalizado = trim($monto);

        if (! str_contains($normalizado, '.')) {
            $normalizado .= '.00';
        } elseif (strlen(substr($normalizado, strpos($normalizado, '.') + 1)) === 1) {
            $normalizado .= '0';
        }

        $comparacionCero = bccomp($normalizado, '0.00', 2);

        if (($permiteCero && $comparacionCero < 0) || (! $permiteCero && $comparacionCero <= 0)) {
            throw new CajaMontoInvalidoException($mensaje);
        }

        if (bccomp($normalizado, self::MAXIMO, 2) > 0) {
            throw new CajaMontoInvalidoException($mensaje);
        }

        return $normalizado;
    }

    public static function cero(): string
    {
        return '0.00';
    }
}
