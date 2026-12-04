<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\MotivoRequeridoException;

/**
 * Motivos obligatorios en bajas y desactivaciones (10.1/RF-007, RN-005).
 */
final class MotivoObligatorioRule
{
    public static function require(?string $motivo, string $message = 'El motivo es obligatorio.'): string
    {
        $motivo = trim((string) $motivo);

        if ($motivo === '') {
            throw new MotivoRequeridoException($message);
        }

        return $motivo;
    }
}
