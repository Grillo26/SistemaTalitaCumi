<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\CantidadInventarioInvalidaException;

/**
 * Validación de cantidades del inventario (10.1/RF-001, RF-004).
 */
final class CantidadInventarioRule
{
    public const MAXIMO = 1_000_000;

    public static function assertValida(mixed $cantidad): int
    {
        if (! is_numeric($cantidad)) {
            throw new CantidadInventarioInvalidaException;
        }

        $cantidad = (int) $cantidad;

        if ($cantidad < 0 || $cantidad > self::MAXIMO) {
            throw new CantidadInventarioInvalidaException;
        }

        return $cantidad;
    }
}
