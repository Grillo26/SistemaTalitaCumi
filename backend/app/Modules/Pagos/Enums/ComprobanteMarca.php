<?php

namespace App\Modules\Pagos\Enums;

/**
 * Marca de entrega del comprobante (08.02/RF-006).
 */
enum ComprobanteMarca: string
{
    case ORIGINAL = 'original';
    case REIMPRESION = 'reimpresion';

    public function label(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::REIMPRESION => 'REIMPRESIÓN',
        };
    }
}
