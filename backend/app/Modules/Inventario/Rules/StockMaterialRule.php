<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\StockMaterialInvalidoException;

/**
 * Stock de material (10.2/RF-005).
 */
final class StockMaterialRule
{
    public const MAXIMO = 1_000_000;

    public static function assertValido(mixed $stock): int
    {
        if (! is_numeric($stock)) {
            throw new StockMaterialInvalidoException;
        }

        $stock = (int) $stock;

        if ($stock < 0 || $stock > self::MAXIMO) {
            throw new StockMaterialInvalidoException;
        }

        return $stock;
    }
}
