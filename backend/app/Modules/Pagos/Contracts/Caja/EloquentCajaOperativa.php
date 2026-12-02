<?php

namespace App\Modules\Pagos\Contracts\Caja;

use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Exceptions\Caja\CajaCerradaException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Rules\Anulaciones\ImputacionCajaAnulacionRule;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;

/**
 * Implementación real de la compuerta (08.03/RF-014; 08.04/RF-005, RF-006).
 *
 * Sin caja: pagos permitidos y pendientes de caja. Abierta: permitidos.
 * Cerrada: 409 CASH_CLOSED con sugerencia de reapertura.
 *
 * Para anulaciones, la caja de la fecha del pago manda; si está cerrada, la
 * anulación se imputa al día actual como ajuste. Si la caja de imputación está
 * cerrada, se bloquea.
 */
final class EloquentCajaOperativa implements CajaOperativaContract
{
    public function estado(int $sucursalId, string $fecha): EstadoCajaDia
    {
        return CajaEstadoDiaRule::para(
            Caja::query()
                ->where('caja.sucursal_id', $sucursalId)
                ->whereDate('caja.fecha', $fecha)
                ->first(),
        );
    }

    public function asegurarPermitePago(int $sucursalId, string $fecha): EstadoCajaDia
    {
        $caja = Caja::query()
            ->where('caja.sucursal_id', $sucursalId)
            ->whereDate('caja.fecha', $fecha)
            ->sharedLock()
            ->first();

        $estado = CajaEstadoDiaRule::assertPermitePago($caja);

        if ($estado === EstadoCajaDia::CERRADA) {
            throw new CajaCerradaException;
        }

        return $estado;
    }

    public function resolverImputacionAnulacion(
        int $sucursalId,
        string $fechaPago,
        string $hoy,
        bool $bloquear = true,
    ): ImputacionCajaAnulacion {
        $cajaPago = $this->caja($sucursalId, $fechaPago, $bloquear);
        $estadoPago = CajaEstadoDiaRule::para($cajaPago);

        // Solo se necesita la caja de hoy si la del pago está cerrada y no es
        // el mismo día. Se bloquea en el mismo orden que el cierre.
        $cajaHoy = null;
        $estadoHoy = EstadoCajaDia::SIN_CAJA;

        if ($estadoPago === EstadoCajaDia::CERRADA && $fechaPago !== $hoy) {
            $cajaHoy = $this->caja($sucursalId, $hoy, $bloquear);
            $estadoHoy = CajaEstadoDiaRule::para($cajaHoy);
        }

        if ($fechaPago === $hoy) {
            $cajaHoy = $cajaPago;
            $estadoHoy = $estadoPago;
        }

        return ImputacionCajaAnulacionRule::resolver(
            fechaPago: $fechaPago,
            hoy: $hoy,
            cajaPagoId: $cajaPago === null ? null : (int) $cajaPago->id,
            cajaPagoEstado: $estadoPago->value,
            cajaHoyId: $cajaHoy === null ? null : (int) $cajaHoy->id,
            cajaHoyEstado: $estadoHoy->value,
        );
    }

    private function caja(int $sucursalId, string $fecha, bool $bloquear): ?Caja
    {
        $query = Caja::query()
            ->where('caja.sucursal_id', $sucursalId)
            ->whereDate('caja.fecha', $fecha);

        if ($bloquear) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
