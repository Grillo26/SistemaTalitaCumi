<?php

namespace App\Modules\Pagos\Enums;

/**
 * Perfiles de papel del comprobante (08.02/RF-004, RNF-008).
 *
 * A5 es el default; A4 está soportado; térmico 80 mm queda PROPUESTO - VALIDAR.
 */
enum PapelComprobante: string
{
    case A5 = 'a5';
    case A4 = 'a4';
    case TERMICO = 'termico';

    public function label(): string
    {
        return match ($this) {
            self::A5 => 'A5',
            self::A4 => 'A4',
            self::TERMICO => 'Térmico 80 mm',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $papel): string => $papel->value, self::cases());
    }
}
