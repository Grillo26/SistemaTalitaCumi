<?php

namespace App\Modules\Pagos\Queries\Anulaciones;

use App\Modules\Pagos\Contracts\Caja\CajaOperativaContract;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Rules\Anulaciones\EfectoAnulacionRule;
use App\Modules\Pagos\Support\Anulaciones\EfectoAnulacion;

/**
 * Cálculo del efecto de una anulación, compartido por la vista previa y la
 * Action (08.04/RF-004, RF-016, RN-004).
 *
 * No escribe. Con `$bloquearCaja = true` la compuerta toma locks de caja; la
 * Action lo invoca dentro de su transacción. La vista previa usa false.
 */
final class CalcularEfectoAnulacion
{
    public function __construct(
        private readonly CajaOperativaContract $caja,
        private readonly SaldoEntidadPagoQuery $saldos,
    ) {}

    public function __invoke(Pago $pago, string $hoy, bool $bloquearCaja = false): EfectoAnulacion
    {
        $saldo = ($this->saldos)($pago);

        $imputacion = $this->caja->resolverImputacionAnulacion(
            (int) $pago->sucursal_id,
            $pago->fecha_pago->toDateString(),
            $hoy,
            $bloquearCaja,
        );

        return EfectoAnulacionRule::calcular(
            montoEsperado: $saldo->montoEsperado,
            pagadoVigente: $saldo->pagadoVigente,
            montoPago: (string) $pago->monto,
            medioPago: (string) $pago->medio_pago,
            fechaPago: $pago->fecha_pago->toDateString(),
            imputacion: $imputacion,
        );
    }
}
