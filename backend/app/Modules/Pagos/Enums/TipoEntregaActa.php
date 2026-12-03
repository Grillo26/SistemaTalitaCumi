<?php

namespace App\Modules\Pagos\Enums;

/**
 * Tipo de entrega del acta de cierre (08.03/RF-009, RF-013).
 */
enum TipoEntregaActa: string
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
