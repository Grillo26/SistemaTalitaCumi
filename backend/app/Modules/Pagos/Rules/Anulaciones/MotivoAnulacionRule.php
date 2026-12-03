<?php

namespace App\Modules\Pagos\Rules\Anulaciones;

use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionObservacionesRequeridasException;

/**
 * Regla pura de observaciones del motivo (08.04/RF-010, CA-002).
 *
 * “Otro” exige observaciones (PROPUESTO - VALIDAR). El largo máximo se valida
 * en el FormRequest.
 */
final class MotivoAnulacionRule
{
    public static function normalizarObservaciones(bool $requiereObservacion, mixed $observaciones): ?string
    {
        $texto = trim((string) ($observaciones ?? ''));

        if ($requiereObservacion && $texto === '') {
            throw new AnulacionObservacionesRequeridasException;
        }

        return $texto === '' ? null : $texto;
    }
}
