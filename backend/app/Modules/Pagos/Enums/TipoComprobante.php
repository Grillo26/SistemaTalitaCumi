<?php

namespace App\Modules\Pagos\Enums;

/**
 * Tipo de comprobante (08.02): comprobante de pago o de anulación.
 */
enum TipoComprobante: string
{
    case PAGO = 'pago';
    case VENTA = 'venta';
    case ANULACION = 'anulacion';

    public function label(): string
    {
        return match ($this) {
            self::PAGO => 'Comprobante de pago',
            self::VENTA => 'Comprobante de venta',
            self::ANULACION => 'Comprobante de anulación',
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
