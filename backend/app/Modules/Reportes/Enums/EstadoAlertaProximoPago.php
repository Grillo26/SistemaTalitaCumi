<?php

namespace App\Modules\Reportes\Enums;

/**
 * Estado visible de una alerta de próximo pago (09.2/RF-002, RF-003, RF-004).
 *
 * No se persiste en la entidad ni en la cuota: se deriva de la fecha, la
 * ventana y el saldo al momento de consultar.
 */
enum EstadoAlertaProximoPago: string
{
    case POR_VENCER = 'por_vencer';
    case VENCIDA = 'vencida';
    case SALDO_PENDIENTE = 'saldo_pendiente';

    public function label(): string
    {
        return match ($this) {
            self::POR_VENCER => 'Por vencer',
            self::VENCIDA => 'Vencida',
            self::SALDO_PENDIENTE => 'Saldo pendiente',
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
