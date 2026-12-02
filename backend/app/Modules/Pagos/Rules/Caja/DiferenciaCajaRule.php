<?php

namespace App\Modules\Pagos\Rules\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaDiferenciaConfirmacionException;
use App\Modules\Pagos\Exceptions\Caja\CajaMontoInvalidoException;
use App\Modules\Pagos\Exceptions\Caja\CajaObservacionesRequeridasException;

/**
 * Diferencia de cierre (08.03/RF-008, RF-010, RN-006, CU-03 FE-02).
 *
 * `diferencia = contado - esperado`. Si es distinta de cero exige
 * observaciones; si su valor absoluto supera el umbral configurado exige
 * confirmación adicional explícita.
 */
final class DiferenciaCajaRule
{
    public const OBSERVACIONES_MAXIMO = 2000;

    public static function calcular(string $esperado, string $contado): string
    {
        return bcsub($contado, $esperado, 2);
    }

    public static function esCero(string $diferencia): bool
    {
        return bccomp($diferencia, '0.00', 2) === 0;
    }

    public static function superaUmbral(string $diferencia, string $umbral): bool
    {
        $absoluta = str_starts_with($diferencia, '-') ? substr($diferencia, 1) : $diferencia;

        return bccomp($absoluta, $umbral, 2) > 0;
    }

    public static function assertObservaciones(string $diferencia, ?string $observaciones): void
    {
        if (self::esCero($diferencia)) {
            return;
        }

        $texto = trim((string) $observaciones);

        if ($texto === '') {
            throw new CajaObservacionesRequeridasException;
        }

        if (mb_strlen($texto) > self::OBSERVACIONES_MAXIMO) {
            throw new CajaMontoInvalidoException(
                'Las observaciones no pueden superar los '.self::OBSERVACIONES_MAXIMO.' caracteres.',
            );
        }
    }

    public static function assertConfirmacion(
        string $diferencia,
        string $umbral,
        bool $confirmada,
    ): void {
        if (self::superaUmbral($diferencia, $umbral) && ! $confirmada) {
            throw new CajaDiferenciaConfirmacionException($diferencia, $umbral);
        }
    }
}
