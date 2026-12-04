<?php

namespace App\Modules\Reportes\Support\Alertas;

/**
 * Cálculo de días entre dos fechas `Y-m-d` sin depender de la zona horaria
 * del servidor.
 */
final class AlertaFecha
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

    public static function legible(string $fecha): string
    {
        $valor = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $valor === false ? $fecha : $valor->format('d/m/Y');
    }
}
