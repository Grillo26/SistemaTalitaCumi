<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fechas del comprobante en la zona horaria configurada (08.02/RF-002).
 */
final class ComprobanteDateFormatter
{
    public static function fecha(string $fecha, string $zona): string
    {
        return CarbonImmutable::parse($fecha, $zona)->format('d/m/Y');
    }

    public static function fechaHora(CarbonInterface|string $fecha, string $zona): string
    {
        return CarbonImmutable::parse($fecha)->setTimezone($zona)->format('d/m/Y H:i');
    }
}
