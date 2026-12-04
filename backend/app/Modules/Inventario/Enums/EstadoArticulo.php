<?php

namespace App\Modules\Inventario\Enums;

/**
 * Estados de un artículo del inventario general (10.1/RF-003).
 *
 * `de_baja` es un estado terminal que solo escribe la acción de baja.
 * Los conteos normales solo admiten los tres estados contables.
 */
enum EstadoArticulo: string
{
    case BUENO = 'bueno';
    case REGULAR = 'regular';
    case DANADO = 'danado';
    case DE_BAJA = 'de_baja';

    public function label(): string
    {
        return match ($this) {
            self::BUENO => 'Bueno',
            self::REGULAR => 'Regular',
            self::DANADO => 'Dañado',
            self::DE_BAJA => 'De baja',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $estado): string => $estado->value, self::cases());
    }

    /**
     * Estados que puede registrar un conteo normal.
     *
     * @return list<string>
     */
    public static function valuesConteo(): array
    {
        return [self::BUENO->value, self::REGULAR->value, self::DANADO->value];
    }

    public static function esBaja(?string $estado): bool
    {
        return $estado === self::DE_BAJA->value;
    }
}
