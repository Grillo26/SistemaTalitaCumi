<?php

namespace App\Modules\Reportes\Enums;

/**
 * Tipo de fila del panel 9.2 — Alertas de próximo pago.
 */
enum TipoAlertaProximoPago: string
{
    case ENTIDAD = 'entidad';
    case CUOTA = 'cuota';

    public function label(): string
    {
        return match ($this) {
            self::ENTIDAD => 'Inscripción o paquete',
            self::CUOTA => 'Cuota de plan',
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
