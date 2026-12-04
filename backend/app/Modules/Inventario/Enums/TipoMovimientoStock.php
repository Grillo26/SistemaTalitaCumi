<?php

namespace App\Modules\Inventario\Enums;

/**
 * Tipos de movimiento de stock de materiales (10.2/RF-005, 10.3/RF-003).
 */
enum TipoMovimientoStock: string
{
    case INICIAL = 'inicial';
    case AJUSTE = 'ajuste';
    case VENTA = 'venta';
    case ANULACION = 'anulacion';

    public function label(): string
    {
        return match ($this) {
            self::INICIAL => 'Stock inicial',
            self::AJUSTE => 'Ajuste manual',
            self::VENTA => 'Venta',
            self::ANULACION => 'Anulación',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $tipo): string => $tipo->value, self::cases());
    }
}
