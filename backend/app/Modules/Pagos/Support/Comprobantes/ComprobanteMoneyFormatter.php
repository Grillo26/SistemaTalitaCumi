<?php

namespace App\Modules\Pagos\Support\Comprobantes;

/**
 * Formato de dinero exacto, sin floats (08.02/RF-002).
 */
final class ComprobanteMoneyFormatter
{
    public static function formatear(string $valor): string
    {
        $normalizado = bcadd($valor, '0', 2);
        [$entero, $decimales] = array_pad(explode('.', $normalizado, 2), 2, '00');
        $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $entero) ?? $entero;

        return 'Bs. '.$entero.','.substr(str_pad($decimales, 2, '0'), 0, 2);
    }
}
