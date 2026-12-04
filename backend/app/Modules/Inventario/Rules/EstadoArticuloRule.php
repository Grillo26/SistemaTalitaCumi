<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Exceptions\EstadoArticuloInvalidoException;

/**
 * Validación de estados del artículo (10.1/RF-003).
 */
final class EstadoArticuloRule
{
    public static function assertContable(?string $estado): string
    {
        if (! in_array($estado, EstadoArticulo::valuesConteo(), true)) {
            throw new EstadoArticuloInvalidoException;
        }

        return (string) $estado;
    }

    public static function assertValido(?string $estado): string
    {
        if (! in_array($estado, EstadoArticulo::values(), true)) {
            throw new EstadoArticuloInvalidoException;
        }

        return (string) $estado;
    }
}
