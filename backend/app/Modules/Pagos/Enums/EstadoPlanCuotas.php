<?php

namespace App\Modules\Pagos\Enums;

/**
 * Estado de un plan de cuotas (08.05/RF-004).
 */
enum EstadoPlanCuotas: string
{
    case ACTIVO = 'activo';
    case COMPLETADO = 'completado';
    case ANULADO = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVO => 'Activo',
            self::COMPLETADO => 'Completado',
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
