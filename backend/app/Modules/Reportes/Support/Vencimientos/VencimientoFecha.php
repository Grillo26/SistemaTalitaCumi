<?php

namespace App\Modules\Reportes\Support\Vencimientos;

/**
 * Fechas del reporte de vencimientos, sin depender de la zona del servidor.
 */
final class VencimientoFecha
{
    public static function dias(string $fecha, string $hoy): int
    {
        $destino = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $origen = \DateTimeImmutable::createFromFormat('!Y-m-d', $hoy);

        if ($destino === false || $origen === false) {
            return 0;
        }

        return (int) floor(($destino->getTimestamp() - $origen->getTimestamp()) / 86400);
    }
}
