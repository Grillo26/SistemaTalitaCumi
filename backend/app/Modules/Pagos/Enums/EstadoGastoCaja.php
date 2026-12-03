<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado de un gasto menor de caja (08.03/RF-005, RN-004).
 *
 * Los gastos no se editan ni se borran: solo pasan de vigente a anulado.
 */
enum EstadoGastoCaja: string
{
    case VIGENTE = 'vigente';
    case ANULADO = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::VIGENTE => 'Vigente',
            self::ANULADO => 'Anulado',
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
