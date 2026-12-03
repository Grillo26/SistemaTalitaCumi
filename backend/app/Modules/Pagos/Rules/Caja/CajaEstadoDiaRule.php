<?php

namespace App\Modules\Pagos\Rules\Caja;

use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Exceptions\Caja\CajaCerradaException;
use App\Modules\Pagos\Exceptions\Caja\CajaNoAbiertaException;
use App\Modules\Pagos\Models\Caja;

/**
 * Estados del día respecto de la caja (08.03/RN-002, RF-014).
 *
 * SIN CAJA: pagos permitidos (quedan pendientes de caja), gastos no.
 * ABIERTA: pagos y gastos permitidos.
 * CERRADA: pagos y gastos bloqueados hasta reabrir.
 */
final class CajaEstadoDiaRule
{
    public static function para(?Caja $caja): EstadoCajaDia
    {
        return match ($caja?->estado) {
            null => EstadoCajaDia::SIN_CAJA,
            EstadoCaja::ABIERTA => EstadoCajaDia::ABIERTA,
            EstadoCaja::CERRADA => EstadoCajaDia::CERRADA,
        };
    }

    public static function assertPermitePago(?Caja $caja): EstadoCajaDia
    {
        $estado = self::para($caja);

        if (! $estado->permitePagos()) {
            throw new CajaCerradaException;
        }

        return $estado;
    }

    public static function assertPermiteGasto(?Caja $caja): EstadoCajaDia
    {
        $estado = self::para($caja);

        if ($estado === EstadoCajaDia::SIN_CAJA) {
            throw new CajaNoAbiertaException('Abrí la caja del día antes de registrar gastos.');
        }

        if (! $estado->permiteGastos()) {
            throw new CajaCerradaException;
        }

        return $estado;
    }

    public static function assertAbierta(?Caja $caja): Caja
    {
        if ($caja === null) {
            throw new CajaNoAbiertaException('No hay una caja abierta para la sucursal y la fecha.');
        }

        if ($caja->estado !== EstadoCaja::ABIERTA) {
            throw new CajaCerradaException;
        }

        return $caja;
    }
}
