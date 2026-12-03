<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado de una imputación pago–cuota (08.05/RF-006, RN-004).
 */
enum EstadoCuotaPago: string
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
