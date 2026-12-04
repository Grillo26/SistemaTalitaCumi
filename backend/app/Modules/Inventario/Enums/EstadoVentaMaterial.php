<?php

namespace App\Modules\Inventario\Enums;

/**
 * Estado comercial de una venta de materiales (10.3/RN-007).
 */
enum EstadoVentaMaterial: string
{
    case PAGADA = 'pagada';
    case ANULADA = 'anulada';

    public function label(): string
    {
        return match ($this) {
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
