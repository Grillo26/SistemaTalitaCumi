<?php

namespace App\Modules\Pagos\Contracts\Caja;

use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Exceptions\Caja\CajaCerradaException;

/**
 * Compuerta de caja para módulos que mueven dinero (08.03/RF-014, RN-002,
 * RN-007; 08.04/RF-005, RF-006, RN-005).
 *
 * 08.01 debe invocarla DENTRO de su transacción, antes de insertar el pago.
 * La lectura toma un bloqueo compartido de la fila de caja; el cierre toma un
 * bloqueo exclusivo, de modo que ningún pago se cuele durante el cierre.
 *
 * 08.04 usa `resolverImputacionAnulacion()` dentro de su transacción. La
 * decisión D/T y el bloqueo están en `ImputacionCajaAnulacionRule`.
 */
interface CajaOperativaContract
{
    public function estado(int $sucursalId, string $fecha): EstadoCajaDia;

    /**
     * @throws CajaCerradaException
     */
    public function asegurarPermitePago(int $sucursalId, string $fecha): EstadoCajaDia;

    /**
     * Resuelve a qué caja se imputa una anulación (08.04/RF-005, RF-006).
     *
     * Con `$bloquear = true` toma `lockForUpdate` de las filas de caja
     * involucradas; debe llamarse dentro de la transacción de la anulación.
     * Con `$bloquear = false` es una lectura para la vista previa.
     */
    public function resolverImputacionAnulacion(
        int $sucursalId,
        string $fechaPago,
        string $hoy,
        bool $bloquear = true,
    ): ImputacionCajaAnulacion;
}
