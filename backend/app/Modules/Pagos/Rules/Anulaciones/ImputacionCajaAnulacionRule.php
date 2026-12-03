<?php

namespace App\Modules\Pagos\Rules\Anulaciones;

use App\Modules\Pagos\Contracts\Caja\ImputacionCajaAnulacion;
use App\Modules\Pagos\Enums\EstadoCajaDia;

/**
 * Regla pura de imputación a caja (08.04/RF-005, RF-006, RN-005).
 *
 * D = fecha del pago; T = hoy en `zona_horaria`.
 * - Caja de D inexistente o abierta: imputar a D.
 * - Caja de D cerrada: imputar a T como ajuste por anulación.
 * - Caja destino cerrada (incluye D = T cerrada): bloquear.
 * - Caja destino inexistente: permitir; el ajuste aparece cuando se abra.
 */
final class ImputacionCajaAnulacionRule
{
    public static function resolver(
        string $fechaPago,
        string $hoy,
        ?int $cajaPagoId,
        string $cajaPagoEstado,
        ?int $cajaHoyId,
        string $cajaHoyEstado,
    ): ImputacionCajaAnulacion {
        $estadoPago = EstadoCajaDia::from($cajaPagoEstado);

        if ($estadoPago !== EstadoCajaDia::CERRADA) {
            return new ImputacionCajaAnulacion(
                fechaImputacion: $fechaPago,
                esAjuste: false,
                cajaId: $cajaPagoId,
                estadoCaja: $estadoPago,
            );
        }

        if ($fechaPago === $hoy) {
            return new ImputacionCajaAnulacion(
                fechaImputacion: $hoy,
                esAjuste: false,
                cajaId: $cajaHoyId,
                estadoCaja: EstadoCajaDia::from($cajaHoyEstado),
                motivoBloqueo: 'CASH_CLOSED',
                accionSugerida: 'REABRIR_CAJA',
            );
        }

        $estadoHoy = EstadoCajaDia::from($cajaHoyEstado);

        if ($estadoHoy === EstadoCajaDia::CERRADA) {
            return new ImputacionCajaAnulacion(
                fechaImputacion: $hoy,
                esAjuste: true,
                cajaId: $cajaHoyId,
                estadoCaja: EstadoCajaDia::CERRADA,
                motivoBloqueo: 'CASH_CLOSED',
                accionSugerida: 'REABRIR_CAJA',
            );
        }

        return new ImputacionCajaAnulacion(
            fechaImputacion: $hoy,
            esAjuste: true,
            cajaId: $cajaHoyId,
            estadoCaja: $estadoHoy,
        );
    }
}
