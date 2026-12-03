<?php

namespace App\Modules\Pagos\Rules\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaMontoInvalidoException;
use App\Modules\Pagos\Exceptions\Caja\CajaMotivoInvalidoException;

/**
 * Motivo y referencia de un gasto menor (08.03/RF-005, RN-004, CU-02 FA-01).
 */
final class GastoMotivoRule
{
    public const MOTIVO_MAXIMO = 200;

    public static function normalizarMotivo(mixed $motivo): string
    {
        $texto = trim((string) $motivo);

        if ($texto === '') {
            throw new CajaMotivoInvalidoException('El detalle del motivo es obligatorio.');
        }

        if (mb_strlen($texto) > self::MOTIVO_MAXIMO) {
            throw new CajaMontoInvalidoException(
                'El detalle del motivo no puede superar los '.self::MOTIVO_MAXIMO.' caracteres.',
            );
        }

        return $texto;
    }

    public static function normalizarReferencia(mixed $comprobante): ?string
    {
        $texto = trim((string) $comprobante);

        if ($texto === '') {
            return null;
        }

        if (mb_strlen($texto) > MontoGastoRule::COMPROBANTE_MAXIMO) {
            throw new CajaMontoInvalidoException(
                'La referencia del comprobante no puede superar los '.MontoGastoRule::COMPROBANTE_MAXIMO.' caracteres.',
            );
        }

        return $texto;
    }

    public static function normalizarMotivoAnulacion(mixed $motivo): string
    {
        $texto = trim((string) $motivo);

        if ($texto === '' || mb_strlen($texto) > 500) {
            throw new CajaMotivoInvalidoException('El motivo de anulación es obligatorio (máximo 500 caracteres).');
        }

        return $texto;
    }
}
