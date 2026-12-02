<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado operativo de la caja de una sucursal y día (08.03/RF-002, RN-001).
 */
enum EstadoCaja: string
{
    case ABIERTA = 'abierta';
    case CERRADA = 'cerrada';

    public function label(): string
    {
        return match ($this) {
            self::ABIERTA => 'Abierta',
            self::CERRADA => 'Cerrada',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $estado): string => $estado->value, self::cases());
    }
}
