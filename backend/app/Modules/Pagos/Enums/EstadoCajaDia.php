<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado derivado de un día respecto de la caja (08.03/RN-002, RF-014).
 *
 * `SIN_CAJA` no se almacena en el pago: es la ausencia de fila `caja` para la
 * sucursal y fecha. Los pagos de un día sin caja quedan pendientes de caja.
 */
enum EstadoCajaDia: string
{
    case SIN_CAJA = 'sin_caja';
    case ABIERTA = 'abierta';
    case CERRADA = 'cerrada';

    public function label(): string
    {
        return match ($this) {
            self::SIN_CAJA => 'Sin caja',
            self::ABIERTA => 'Abierta',
            self::CERRADA => 'Cerrada',
        };
    }

    public function permitePagos(): bool
    {
        return $this !== self::CERRADA;
    }

    public function permiteGastos(): bool
    {
        return $this === self::ABIERTA;
    }

    public function pendienteCaja(): bool
    {
        return $this === self::SIN_CAJA;
    }
}
