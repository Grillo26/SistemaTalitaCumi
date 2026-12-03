<?php

namespace App\Modules\Pagos\Enums;

/**
 * Tipo de entrega de un comprobante (08.02/RF-005, RF-006).
 */
enum TipoEntregaComprobante: string
{
    case ORIGINAL = 'original';
    case REIMPRESION = 'reimpresion';

    public function label(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::REIMPRESION => 'Reimpresión',
        };
    }
}
