<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado base de una cuota (08.05/RF-004). `vencida` se deriva por fecha y
 * saldo en la capa de lectura; no se persiste.
 */
enum EstadoCuota: string
{
    case PENDIENTE = 'pendiente';
    case PARCIAL = 'parcial';
    case PAGADA = 'pagada';
    case ANULADA = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::PARCIAL => 'Parcialmente pagada',
            self::PAGADA => 'Pagada',
            self::ANULADA => 'Anulada',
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
