<?php

namespace App\Modules\Pagos\Rules\Anulaciones;

use App\Modules\Pagos\Contracts\Caja\ImputacionCajaAnulacion;
use App\Modules\Pagos\Support\Anulaciones\EfectoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\EfectoAnulacionBloqueo;
use JsonException;

/**
 * Regla pura del efecto de una anulación (08.04/RF-004, RF-016, RN-004).
 *
 * Saldo antes = monto esperado - pagos vigentes (incluye el pago a anular).
 * Saldo después = saldo antes + monto del pago anulado.
 *
 * La misma regla alimenta la vista previa y la Action; el hash SHA-256 del
 * efecto permite detectar cambios entre ambas (RT-001).
 */
final class EfectoAnulacionRule
{
    /**
     * @throws JsonException
     */
    public static function calcular(
        string $montoEsperado,
        string $pagadoVigente,
        string $montoPago,
        string $medioPago,
        string $fechaPago,
        ImputacionCajaAnulacion $imputacion,
    ): EfectoAnulacion {
        $montoEsperado = bcadd($montoEsperado, '0', 2);
        $pagadoVigente = bcadd($pagadoVigente, '0', 2);
        $montoPago = bcadd($montoPago, '0', 2);

        $saldoAntes = bcsub($montoEsperado, $pagadoVigente, 2);

        if (bccomp($saldoAntes, '0', 2) < 0) {
            return self::bloqueado(
                montoEsperado: $montoEsperado,
                pagadoVigente: $pagadoVigente,
                montoPago: $montoPago,
                medioPago: $medioPago,
                fechaPago: $fechaPago,
                imputacion: $imputacion,
                bloqueo: new EfectoAnulacionBloqueo(
                    codigo: 'ANULACION_SALDO_INCONSISTENTE',
                    mensaje: 'El saldo derivado de la entidad es negativo. Revisá los pagos vigentes y el monto esperado antes de anular.',
                ),
            );
        }

        $saldoDespues = bcadd($saldoAntes, $montoPago, 2);

        if (bccomp($saldoDespues, $montoEsperado, 2) > 0) {
            return self::bloqueado(
                montoEsperado: $montoEsperado,
                pagadoVigente: $pagadoVigente,
                montoPago: $montoPago,
                medioPago: $medioPago,
                fechaPago: $fechaPago,
                imputacion: $imputacion,
                bloqueo: new EfectoAnulacionBloqueo(
                    codigo: 'ANULACION_SALDO_INCONSISTENTE',
                    mensaje: 'El saldo resultante supera el monto esperado. Revisá los pagos de la entidad antes de anular.',
                ),
                saldoAntes: $saldoAntes,
                saldoDespues: $saldoDespues,
            );
        }

        if (! $imputacion->permite()) {
            return self::bloqueado(
                montoEsperado: $montoEsperado,
                pagadoVigente: $pagadoVigente,
                montoPago: $montoPago,
                medioPago: $medioPago,
                fechaPago: $fechaPago,
                imputacion: $imputacion,
                bloqueo: new EfectoAnulacionBloqueo(
                    codigo: (string) $imputacion->motivoBloqueo,
                    mensaje: 'La caja de imputación está cerrada. Reabrí la caja con autorización para anular este pago.',
                    accionSugerida: $imputacion->accionSugerida,
                ),
                saldoAntes: $saldoAntes,
                saldoDespues: $saldoDespues,
            );
        }

        $hash = self::hash([
            'monto_esperado' => $montoEsperado,
            'pagado_vigente' => $pagadoVigente,
            'saldo_antes' => $saldoAntes,
            'saldo_despues' => $saldoDespues,
            'monto' => $montoPago,
            'medio_pago' => $medioPago,
            'fecha_pago' => $fechaPago,
            'fecha_imputacion' => $imputacion->fechaImputacion,
            'es_ajuste' => $imputacion->esAjuste,
            'caja_id' => $imputacion->cajaId,
            'caja_estado' => $imputacion->estadoCaja->value,
        ]);

        return new EfectoAnulacion(
            saldoAntes: $saldoAntes,
            saldoDespues: $saldoDespues,
            monto: $montoPago,
            medioPago: $medioPago,
            fechaPago: $fechaPago,
            imputacion: $imputacion,
            bloqueo: null,
            montoEsperado: $montoEsperado,
            pagadoVigente: $pagadoVigente,
            hash: $hash,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws JsonException
     */
    public static function hash(array $payload): string
    {
        ksort($payload);

        return hash('sha256', json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));
    }

    private static function bloqueado(
        string $montoEsperado,
        string $pagadoVigente,
        string $montoPago,
        string $medioPago,
        string $fechaPago,
        ImputacionCajaAnulacion $imputacion,
        EfectoAnulacionBloqueo $bloqueo,
        string $saldoAntes = '0.00',
        string $saldoDespues = '0.00',
    ): EfectoAnulacion {
        return new EfectoAnulacion(
            saldoAntes: $saldoAntes,
            saldoDespues: $saldoDespues,
            monto: $montoPago,
            medioPago: $medioPago,
            fechaPago: $fechaPago,
            imputacion: $imputacion,
            bloqueo: $bloqueo,
            montoEsperado: $montoEsperado,
            pagadoVigente: $pagadoVigente,
            hash: null,
        );
    }
}
