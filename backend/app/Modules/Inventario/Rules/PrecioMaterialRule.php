<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\PrecioMaterialInvalidoException;

/**
 * Precio de material como decimal exacto (10.2/RF-003, RN-001).
 */
final class PrecioMaterialRule
{
    private const PATTERN = '/^\d{1,10}(\.\d{1,2})?$/';

    public const MAXIMO = '9999999999.99';

    public static function normalizar(mixed $precio): string
    {
        if (is_int($precio) || is_float($precio)) {
            $precio = (string) $precio;
        }

        if (! is_string($precio) || preg_match(self::PATTERN, trim($precio)) !== 1) {
            throw new PrecioMaterialInvalidoException;
        }

        $normalizado = trim($precio);

        if (! str_contains($normalizado, '.')) {
            $normalizado .= '.00';
        } elseif (strlen(substr($normalizado, strpos($normalizado, '.') + 1)) === 1) {
            $normalizado .= '0';
        }

        if (bccomp($normalizado, '0.00', 2) <= 0 || bccomp($normalizado, self::MAXIMO, 2) > 0) {
            throw new PrecioMaterialInvalidoException;
        }

        return $normalizado;
    }
}
