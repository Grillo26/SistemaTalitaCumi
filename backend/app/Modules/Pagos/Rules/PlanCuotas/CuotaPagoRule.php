<?php

namespace App\Modules\Pagos\Rules\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaMontoExcedidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaNoEncontradaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaPagoImputacionDuplicadaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaPagoSumaInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaYaAnuladaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasMontoInvalidoException;
use App\Modules\Pagos\Models\Cuota;

/**
 * Regla pura de imputación de un pago a cuotas (08.05/RF-006, RN-004,
 * CA-003, CA-004).
 */
final class CuotaPagoRule
{
    /**
     * @param  array<int, mixed>  $imputaciones
     * @param  iterable<Cuota>  $cuotas
     * @return list<array{cuota: Cuota, monto: string}>
     */
    public static function normalizar(array $imputaciones, iterable $cuotas, string $montoPago): array
    {
        $porId = [];

        foreach ($cuotas as $cuota) {
            $porId[(int) $cuota->id] = $cuota;
        }

        $normalizadas = [];
        $vistos = [];
        $suma = '0.00';

        foreach ($imputaciones as $imputacion) {
            $cuotaId = (int) (is_array($imputacion) ? ($imputacion['cuota_id'] ?? 0) : 0);
            $monto = trim((string) (is_array($imputacion) ? ($imputacion['monto'] ?? '') : ''));

            if (preg_match('/^\d{1,10}(\.\d{1,2})?$/', $monto) !== 1) {
                throw new PlanCuotasMontoInvalidoException('El monto imputado a la cuota no es válido.');
            }

            $monto = bcadd($monto, '0', 2);

            if (bccomp($monto, '0', 2) <= 0) {
                throw new PlanCuotasMontoInvalidoException('El monto imputado a la cuota debe ser mayor a cero.');
            }

            $cuota = $porId[$cuotaId] ?? null;

            if ($cuota === null) {
                throw new CuotaNoEncontradaException('La cuota indicada no pertenece al plan.');
            }

            if (isset($vistos[$cuotaId])) {
                throw new CuotaPagoImputacionDuplicadaException;
            }

            if ($cuota->estado === EstadoCuota::ANULADA) {
                throw new CuotaYaAnuladaException;
            }

            $disponible = bcsub((string) $cuota->monto, (string) $cuota->monto_pagado, 2);

            if (bccomp($disponible, '0', 2) <= 0) {
                throw new CuotaMontoExcedidoException('0.00');
            }

            if (bccomp($monto, $disponible, 2) > 0) {
                throw new CuotaMontoExcedidoException($disponible);
            }

            $vistos[$cuotaId] = true;
            $normalizadas[] = ['cuota' => $cuota, 'monto' => $monto];
            $suma = bcadd($suma, $monto, 2);
        }

        $montoPago = bcadd($montoPago, '0', 2);

        if (bccomp($suma, $montoPago, 2) !== 0) {
            throw new CuotaPagoSumaInvalidaException($suma, $montoPago);
        }

        return $normalizadas;
    }
}
