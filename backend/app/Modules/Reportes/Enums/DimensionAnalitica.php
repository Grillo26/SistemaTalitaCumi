<?php

namespace App\Modules\Reportes\Enums;

/**
 * Dimensiones del reporte analítico 9.4.
 */
enum DimensionAnalitica: string
{
    case SERVICIO = 'servicio';
    case PROFESIONAL = 'profesional';
    case SUCURSAL = 'sucursal';

    public function label(): string
    {
        return match ($this) {
            self::SERVICIO => 'Servicio',
            self::PROFESIONAL => 'Profesional',
            self::SUCURSAL => 'Sucursal',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $dimension): string => $dimension->value, self::cases());
    }
}
