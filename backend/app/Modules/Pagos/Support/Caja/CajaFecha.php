<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaFechaInvalidaException;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

/**
 * Fechas de caja en la zona horaria configurada (08.03/RF-002, RN-001).
 */
final class CajaFecha
{
    public static function hoy(CajaSettings $settings): string
    {
        return CarbonImmutable::now($settings->zonaHoraria())->toDateString();
    }

    public static function resolver(CajaSettings $settings, ?string $fecha): string
    {
        $fecha = $fecha === null || trim($fecha) === '' ? self::hoy($settings) : trim($fecha);

        self::assertValida($fecha);

        return $fecha;
    }

    public static function assertValida(string $fecha): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if ($parsed === false || $parsed->format('Y-m-d') !== $fecha) {
            throw new CajaFechaInvalidaException;
        }
    }
}
