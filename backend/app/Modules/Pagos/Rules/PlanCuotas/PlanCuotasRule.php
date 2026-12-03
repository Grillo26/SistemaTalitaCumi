<?php

namespace App\Modules\Pagos\Rules\PlanCuotas;

use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasCantidadInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasFechaInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasMontoInvalidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSumaInvalidaException;
use DateTimeImmutable;

/**
 * Regla pura de creación/modificación de un plan de cuotas
 * (08.05/RF-002, RF-003, RN-002, RN-003, RT-001).
 */
final class PlanCuotasRule
{
    /**
     * @param  array<int, mixed>  $cuotas
     * @return list<array{numero: int, monto: string, fecha_vencimiento: string}>
     */
    public static function normalizar(array $cuotas, int $maximo, string $saldo): array
    {
        $cantidad = count($cuotas);

        if ($cantidad < 1 || $cantidad > $maximo) {
            throw new PlanCuotasCantidadInvalidaException($maximo);
        }

        $normalizadas = [];
        $suma = '0.00';

        foreach (array_values($cuotas) as $indice => $cuota) {
            $monto = trim((string) (is_array($cuota) ? ($cuota['monto'] ?? '') : ''));

            if (preg_match('/^\d{1,10}(\.\d{1,2})?$/', $monto) !== 1) {
                throw new PlanCuotasMontoInvalidoException;
            }

            $monto = bcadd($monto, '0', 2);

            if (bccomp($monto, '0', 2) <= 0) {
                throw new PlanCuotasMontoInvalidoException;
            }

            $fecha = trim((string) (is_array($cuota) ? ($cuota['fecha_vencimiento'] ?? '') : ''));
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

            if ($parsed === false || $parsed->format('Y-m-d') !== $fecha) {
                throw new PlanCuotasFechaInvalidaException;
            }

            $normalizadas[] = [
                'numero' => $indice + 1,
                'monto' => $monto,
                'fecha_vencimiento' => $fecha,
            ];
            $suma = bcadd($suma, $monto, 2);
        }

        $saldo = bcadd($saldo, '0', 2);

        if (bccomp($suma, $saldo, 2) !== 0) {
            throw new PlanCuotasSumaInvalidaException(
                suma: $suma,
                saldo: $saldo,
                diferencia: bcsub($suma, $saldo, 2),
            );
        }

        return $normalizadas;
    }

    /**
     * @param  list<array{monto: string}>  $cuotas
     */
    public static function sumar(array $cuotas): string
    {
        $suma = '0.00';

        foreach ($cuotas as $cuota) {
            $suma = bcadd($suma, (string) $cuota['monto'], 2);
        }

        return $suma;
    }
}
